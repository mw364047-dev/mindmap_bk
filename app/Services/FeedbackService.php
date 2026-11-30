<?php

namespace App\Services;

use App\Models\FeedbackTemplate;
use App\Models\Mindmap;
use App\Models\PracticeAnswer;
use App\Models\PracticeQuestion;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pemeriksaan struktur mind map berdasarkan delapan aturan pembelajaran.
 * Seluruh logika evaluasi berada di service ini agar dapat diuji tanpa controller.
 */
class FeedbackService
{
    private const RULE_COUNT = 8;

    private const SUCCESS_MESSAGES = [
        1 => 'Topik pusat sudah terisi dan terdiri dari maksimal lima kata.',
        2 => 'Jumlah cabang utama sudah berada pada rentang tiga sampai tujuh.',
        3 => 'Setiap cabang utama sudah memiliki sedikitnya satu sub-cabang.',
        4 => 'Label cabang dan sub-cabang sudah ringkas, maksimal tiga kata.',
        5 => 'Setiap node memiliki label yang berbeda.',
        6 => 'Mind map sudah memiliki sedikitnya satu hubungan silang.',
        7 => 'Sedikitnya tujuh puluh persen kata kunci latihan sudah dipakai sebagai label.',
        8 => 'Semua node terhubung melalui struktur cabang mind map.',
    ];

    private const FALLBACK_MESSAGES = [
        1 => 'Tulis topik utama di pusat dengan maksimal lima kata.',
        2 => 'Susun tiga sampai tujuh cabang utama dari topik pusat.',
        3 => 'Tambahkan sedikitnya satu sub-cabang pada cabang {cabang}.',
        4 => 'Ringkas label node {node} menjadi maksimal tiga kata.',
        5 => 'Ada label yang berulang: {node}. Gabungkan atau bedakan gagasannya.',
        6 => 'Hubungkan dua gagasan yang berkaitan dari cabang berbeda.',
        7 => 'Tambahkan kata kunci latihan ke label node. Kata yang belum digunakan: {kata_kunci}.',
        8 => 'Periksa node {node}; node ini belum terhubung ke struktur mind map.',
    ];

    public function __construct(private readonly MindmapDataService $dataService)
    {
    }

    /**
     * Evaluasi murni; dapat diuji tanpa database.
     *
     * @param array<int, string> $keywords Kata kunci yang dipilih siswa pada latihan topik terkait.
     * @param array<int|string, string> $templateMessages Isi feedback_templates, diindeks aturan_no.
     * @return array{hasil_cek: array<int, array{terpenuhi: bool, pesan: string, node_terkait: array<int, string>, aturan_no: int}>, jumlah_terpenuhi: int, jumlah_aturan: int, ringkasan: string}
     */
    public function evaluate(array $input, array $keywords = [], array $templateMessages = []): array
    {
        // Data kosong tetap menghasilkan delapan catatan yang dapat ditindaklanjuti.
        if ($input === []) {
            $input = ['pusat' => '', 'cabang' => [], 'relasi' => []];
        }
        $originalCenter = is_string($input['pusat'] ?? null) ? trim(strip_tags($input['pusat'])) : '';
        $emptyCenter = $originalCenter === '';
        if ($emptyCenter) {
            $input['pusat'] = 'Topik belum ditulis';
        }

        $data = $this->dataService->normalize($input);
        if ($emptyCenter) {
            $data['pusat'] = '';
        }

        $nodes = $this->flattenNodes($data);
        $byId = [];
        foreach ($nodes as $node) {
            $byId[$node['id']] = $node;
        }

        $root = $byId[MindmapDataService::ROOT_ID];
        $branches = $data['cabang'];

        // Setiap aturan mempunyai metode khusus agar perubahan dan pengujiannya terisolasi.
        $ruleResults = [
            $this->checkCenterTopic($root, $templateMessages),
            $this->checkMainBranchCount($branches, $templateMessages),
            $this->checkMainBranchChildren($branches, $templateMessages),
            $this->checkNodeLabelLength($nodes, $templateMessages),
            $this->checkDuplicateNodeLabels($nodes, $templateMessages),
            $this->checkCrossRelations($nodes, $data['relasi'], $branches, $templateMessages),
            $this->checkPracticeKeywordUsage($nodes, $keywords, $templateMessages),
            $this->checkNodeConnectivity($nodes, $data['relasi'], $byId, $templateMessages),
        ];

        $satisfied = count(array_filter($ruleResults, fn ($result) => $result['terpenuhi']));

        return [
            'hasil_cek' => $ruleResults,
            'jumlah_terpenuhi' => $satisfied,
            'jumlah_aturan' => self::RULE_COUNT,
            'ringkasan' => sprintf('%d dari %d hal sudah terpenuhi.', $satisfied, self::RULE_COUNT),
        ];
    }

    /** Aturan 1: topik pusat terisi dan maksimal lima kata. */
    private function checkCenterTopic(array $root, array $templates): array
    {
        $fulfilled = $root['label'] !== '' && $this->wordCount($root['label']) <= 5;

        return $this->ruleResult(
            1,
            $fulfilled,
            $fulfilled ? [] : [MindmapDataService::ROOT_ID],
            $templates,
            ['node' => $root['label']]
        );
    }

    /** Aturan 2: terdapat tiga sampai tujuh cabang utama. */
    private function checkMainBranchCount(array $branches, array $templates): array
    {
        $count = count($branches);
        $fulfilled = $count >= 3 && $count <= 7;
        $related = $fulfilled
            ? []
            : array_merge([MindmapDataService::ROOT_ID], array_map(fn ($node) => (string) $node['id'], $branches));

        return $this->ruleResult(2, $fulfilled, $related, $templates, ['jumlah' => (string) $count]);
    }

    /** Aturan 3: setiap cabang utama memiliki paling sedikit satu anak langsung. */
    private function checkMainBranchChildren(array $branches, array $templates): array
    {
        $withoutChildren = array_values(array_filter(
            $branches,
            fn (array $branch): bool => count($branch['anak'] ?? []) < 1
        ));
        $fulfilled = $branches !== [] && $withoutChildren === [];
        $names = array_map(fn ($branch) => $branch['label'], $withoutChildren);
        $related = $fulfilled
            ? []
            : ($branches === []
                ? [MindmapDataService::ROOT_ID]
                : array_map(fn ($branch) => (string) $branch['id'], $withoutChildren));

        return $this->ruleResult(
            3,
            $fulfilled,
            $related,
            $templates,
            ['cabang' => $names !== [] ? implode(', ', $names) : 'utama']
        );
    }

    /** Aturan 4: label cabang dan sub-cabang maksimal tiga kata. */
    private function checkNodeLabelLength(array $nodes, array $templates): array
    {
        $longLabels = array_values(array_filter(
            array_slice($nodes, 1),
            fn (array $node): bool => $this->wordCount($node['label']) > 3
        ));
        $fulfilled = $longLabels === [];

        return $this->ruleResult(
            4,
            $fulfilled,
            $fulfilled ? [] : array_map(fn ($node) => $node['id'], $longLabels),
            $templates,
            ['node' => $longLabels[0]['label'] ?? 'yang terlalu panjang']
        );
    }

    /** Aturan 5: seluruh label unik setelah normalisasi kapital, spasi, dan aksen. */
    private function checkDuplicateNodeLabels(array $nodes, array $templates): array
    {
        $groups = [];
        foreach ($nodes as $node) {
            $key = $this->comparisonKey($node['label']);
            if ($key !== '') {
                $groups[$key][] = $node;
            }
        }

        $related = [];
        $names = [];
        foreach ($groups as $sameLabelNodes) {
            if (count($sameLabelNodes) < 2) {
                continue;
            }
            foreach ($sameLabelNodes as $node) {
                $related[$node['id']] = true;
            }
            $names[] = $sameLabelNodes[0]['label'];
        }
        $fulfilled = $related === [];

        return $this->ruleResult(
            5,
            $fulfilled,
            $fulfilled ? [] : array_keys($related),
            $templates,
            ['node' => implode(', ', array_values(array_unique($names)))]
        );
    }

    /** Aturan 6: terdapat relasi eksplisit selain hubungan induk-anak dalam pohon. */
    private function checkCrossRelations(array $nodes, array $relations, array $branches, array $templates): array
    {
        $fulfilled = $this->hasCrossRelation($nodes, $relations);
        $related = array_slice(array_map(fn ($node) => (string) $node['id'], $branches), 0, 2);

        return $this->ruleResult(
            6,
            $fulfilled,
            $fulfilled ? [] : ($related !== [] ? $related : [MindmapDataService::ROOT_ID]),
            $templates,
            []
        );
    }

    /** Aturan 7: minimal 70% kata kunci latihan dipakai sebagai label node. */
    private function checkPracticeKeywordUsage(array $nodes, array $keywords, array $templates): array
    {
        $normalizedKeywords = [];
        foreach ($keywords as $keyword) {
            if (! is_string($keyword)) {
                continue;
            }
            $clean = $this->cleanWhitespace($keyword);
            $key = $this->comparisonKey($clean);
            if ($key !== '') {
                $normalizedKeywords[$key] = $clean;
            }
        }

        $labelsByKey = [];
        foreach ($nodes as $node) {
            $key = $this->comparisonKey($node['label']);
            if ($key !== '') {
                $labelsByKey[$key][] = $node['id'];
            }
        }

        $used = [];
        $unused = [];
        foreach ($normalizedKeywords as $key => $keyword) {
            if (isset($labelsByKey[$key])) {
                $used[$key] = $keyword;
            } else {
                $unused[] = $keyword;
            }
        }

        $total = count($normalizedKeywords);
        $minimum = $total > 0 ? (int) ceil($total * 0.70) : 1;
        $fulfilled = $total > 0 && count($used) >= $minimum;
        $related = [];
        if (! $fulfilled) {
            $related = array_map(
                fn ($node) => $node['id'],
                array_slice($nodes, 1)
            );
        }

        $result = $this->ruleResult(
            7,
            $fulfilled,
            $related,
            $templates,
            ['kata_kunci' => implode(', ', $unused)]
        );

        if (! $fulfilled && $total === 0) {
            $template = (string) ($templates[7] ?? self::FALLBACK_MESSAGES[7]);
            $message = strtr($template, ['{kata_kunci}' => '']);
            $result['pesan'] = rtrim($message, " .\t\n")
                . ' Pilih kata kunci pada latihan topik ini terlebih dahulu.';
        }

        return $result;
    }

    /** Aturan 8: semua node terhubung pada graf yang berakar di topik pusat. */
    private function checkNodeConnectivity(array $nodes, array $relations, array $byId, array $templates): array
    {
        $isolatedIds = $this->findIsolatedNodes($nodes, $relations);
        $fulfilled = $isolatedIds === [];
        $names = array_map(fn ($id) => $byId[$id]['label'] ?? $id, $isolatedIds);

        return $this->ruleResult(
            8,
            $fulfilled,
            $fulfilled ? [] : $isolatedIds,
            $templates,
            ['node' => implode(', ', $names)]
        );
    }

    /** Evaluasi lalu simpan satu catatan pemeriksaan baru pada auto_feedbacks. */
    public function checkAndStore(Mindmap $mindmap, User $student): array
    {
        if ((int) $mindmap->user_id !== (int) $student->id) {
            abort(403);
        }

        $keywords = $this->keywordsUsedInPractice($mindmap, $student);
        $templates = FeedbackTemplate::query()
            ->where('aktif', true)
            ->pluck('pesan', 'aturan_no')
            ->all();

        $evaluation = $this->evaluate(
            is_array($mindmap->data_json) ? $mindmap->data_json : [],
            $keywords,
            $templates
        );

        $record = DB::transaction(fn () => $mindmap->autoFeedbacks()->create([
            'hasil_cek' => $evaluation['hasil_cek'],
            'jumlah_terpenuhi' => $evaluation['jumlah_terpenuhi'],
            'created_at' => now(),
        ]), 3);

        return [
            'id' => $record->id,
            'hasil_cek' => $evaluation['hasil_cek'],
            'jumlah_terpenuhi' => $evaluation['jumlah_terpenuhi'],
            'jumlah_aturan' => $evaluation['jumlah_aturan'],
            'ringkasan' => $evaluation['ringkasan'],
            'created_at' => $record->created_at?->toISOString(),
        ];
    }

    /** @return array<int, string> */
    private function keywordsUsedInPractice(Mindmap $mindmap, User $student): array
    {
        if (! $mindmap->topic_id) {
            return [];
        }

        $question = PracticeQuestion::query()
            ->where('topic_id', $mindmap->topic_id)
            ->where('tipe', 'kata_kunci')
            ->first();

        if (! $question) {
            return [];
        }

        $answer = PracticeAnswer::query()
            ->where('user_id', $student->id)
            ->where('question_id', $question->id)
            ->first()?->jawaban;

        $selected = is_array($answer) && is_array($answer['kata_kunci'] ?? null)
            ? $answer['kata_kunci']
            : [];

        return array_values(array_unique(array_filter($selected, fn ($word) => is_string($word) && $this->cleanWhitespace($word) !== '')));
    }

    /** @return array<int, array{id: string, label: string, parent_id: ?string}> */
    private function flattenNodes(array $data): array
    {
        $nodes = [[
            'id' => MindmapDataService::ROOT_ID,
            'label' => $data['pusat'],
            'parent_id' => null,
        ]];

        $walk = function (array $items, string $parentId) use (&$walk, &$nodes): void {
            foreach ($items as $item) {
                $id = (string) $item['id'];
                $nodes[] = ['id' => $id, 'label' => $item['label'], 'parent_id' => $parentId];
                $walk($item['anak'] ?? [], $id);
            }
        };
        $walk($data['cabang'], MindmapDataService::ROOT_ID);

        return $nodes;
    }

    /** Hubungan silang tidak menghitung garis induk-anak yang sudah ada di pohon. */
    private function hasCrossRelation(array $nodes, array $relations): bool
    {
        $treeEdges = [];
        foreach ($nodes as $node) {
            if ($node['parent_id'] === null) {
                continue;
            }
            $pair = [$node['parent_id'], $node['id']];
            sort($pair, SORT_STRING);
            $treeEdges[implode('|', $pair)] = true;
        }

        foreach ($relations as $pair) {
            if (! is_array($pair) || count($pair) !== 2) {
                continue;
            }
            $candidate = [(string) $pair[0], (string) $pair[1]];
            sort($candidate, SORT_STRING);
            if (! isset($treeEdges[implode('|', $candidate)])) {
                return true;
            }
        }

        return false;
    }

    /** @param array<int, array{id: string, label: string, parent_id: ?string}> $nodes */
    private function findIsolatedNodes(array $nodes, array $relations): array
    {
        $adjacency = [];
        foreach ($nodes as $node) {
            $adjacency[$node['id']] = [];
        }

        foreach ($nodes as $node) {
            if ($node['parent_id'] !== null && isset($adjacency[$node['parent_id']])) {
                $adjacency[$node['id']][] = $node['parent_id'];
                $adjacency[$node['parent_id']][] = $node['id'];
            }
        }

        foreach ($relations as $pair) {
            if (is_array($pair) && count($pair) === 2) {
                [$from, $to] = $pair;
                if (isset($adjacency[$from], $adjacency[$to])) {
                    $adjacency[$from][] = $to;
                    $adjacency[$to][] = $from;
                }
            }
        }

        $visited = [];
        $queue = [MindmapDataService::ROOT_ID];
        while ($queue !== []) {
            $current = array_shift($queue);
            if (isset($visited[$current])) {
                continue;
            }
            $visited[$current] = true;
            foreach ($adjacency[$current] ?? [] as $neighbor) {
                if (! isset($visited[$neighbor])) {
                    $queue[] = $neighbor;
                }
            }
        }

        $isolated = [];
        foreach ($adjacency as $id => $neighbors) {
            if ($neighbors === [] || ! isset($visited[$id])) {
                $isolated[] = $id;
            }
        }

        return $isolated;
    }

    private function ruleResult(int $number, bool $fulfilled, array $related, array $templates, array $replacements): array
    {
        if ($fulfilled) {
            $message = self::SUCCESS_MESSAGES[$number];
        } else {
            $template = $templates[$number] ?? self::FALLBACK_MESSAGES[$number];
            $tokens = [];
            foreach ($replacements as $key => $value) {
                $tokens['{' . $key . '}'] = (string) $value;
            }
            $message = strtr((string) $template, $tokens);
            if ($number === 7 && isset($replacements['kata_kunci']) && ! str_contains((string) $template, '{kata_kunci}')) {
                $message .= ' Kata kunci yang belum digunakan: ' . $replacements['kata_kunci'] . '.';
            }
        }

        return [
            'aturan_no' => $number,
            'terpenuhi' => $fulfilled,
            'pesan' => $message,
            'node_terkait' => array_values(array_unique(array_map('strval', $related))),
        ];
    }

    private function wordCount(string $label): int
    {
        $words = preg_split('/\s+/u', $this->cleanWhitespace($label), -1, PREG_SPLIT_NO_EMPTY);

        return $words === false ? 0 : count($words);
    }

    private function cleanWhitespace(string $value): string
    {
        return preg_replace('/\s+/u', ' ', trim($value)) ?? trim($value);
    }

    /** Case-insensitive, whitespace-insensitive, and Latin-accent-insensitive key. */
    private function comparisonKey(string $value): string
    {
        $value = $this->cleanWhitespace($value);
        if (class_exists(\Normalizer::class)) {
            $value = \Normalizer::normalize($value, \Normalizer::FORM_D) ?: $value;
            $value = preg_replace('/\p{Mn}+/u', '', $value) ?? $value;
        } elseif (function_exists('iconv')) {
            $folded = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
            if (is_string($folded)) {
                $value = $folded;
            }
        }

        return function_exists('mb_strtolower')
            ? mb_strtolower($value, 'UTF-8')
            : strtolower($value);
    }
}
