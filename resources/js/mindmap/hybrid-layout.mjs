/**
 * Pure mixed-direction mind-map layout.
 * A node's `arah` describes how that node's direct children are arranged.
 * Vertical: children are spread below the node.
 * Horizontal: children are stacked to the right of the node.
 */
export function normalizeNodeDirection(value) {
    return value === 'horizontal' ? 'horizontal' : 'vertical';
}

export function measureHybridSubtree(node, getSize, horizontalGap = 66, verticalGap = 58) {
    const size = getSize(node) || {};
    const width = Math.max(110, Number(size.width) || 150);
    const height = Math.max(44, Number(size.height) || 52);
    const direction = normalizeNodeDirection(node?.data?.arah ?? node?.arah);
    const sourceChildren = Array.isArray(node?.children) ? node.children : [];
    const children = (node?.expanded === false ? [] : sourceChildren).map((child) =>
        measureHybridSubtree(child, getSize, horizontalGap, verticalGap)
    );

    let subtreeWidth = width;
    let subtreeHeight = height;

    if (children.length > 0 && direction === 'vertical') {
        const rowWidth = children.reduce((sum, child) => sum + child.subtreeWidth, 0)
            + (children.length - 1) * horizontalGap;
        subtreeWidth = Math.max(width, rowWidth);
        subtreeHeight = height + verticalGap + Math.max(...children.map((child) => child.subtreeHeight));
    } else if (children.length > 0) {
        const columnHeight = children.reduce((sum, child) => sum + child.subtreeHeight, 0)
            + (children.length - 1) * verticalGap;
        subtreeHeight = Math.max(height, columnHeight);
        subtreeWidth = width + horizontalGap + Math.max(...children.map((child) => child.subtreeWidth));
    }

    return { node, width, height, direction, children, subtreeWidth, subtreeHeight };
}

/** Returns absolute positions for each node without mutating the input tree. */
export function placeHybridSubtree(metrics, rootLeft, rootTop, horizontalGap = 66, verticalGap = 58) {
    const placements = [];

    function place(item, boxLeft, boxTop) {
        // Vertical nodes are centered over their child row. Horizontal nodes
        // start at the left edge and are centered against their child column.
        const left = boxLeft + (item.direction === 'vertical' ? (item.subtreeWidth - item.width) / 2 : 0);
        const top = boxTop + (item.direction === 'horizontal' ? (item.subtreeHeight - item.height) / 2 : 0);
        placements.push({ node: item.node, left, top, width: item.width, height: item.height, direction: item.direction });

        if (item.children.length === 0) return;

        if (item.direction === 'vertical') {
            const rowWidth = item.children.reduce((sum, child) => sum + child.subtreeWidth, 0)
                + (item.children.length - 1) * horizontalGap;
            let cursor = left + item.width / 2 - rowWidth / 2;
            const childTop = top + item.height + verticalGap;
            for (const child of item.children) {
                place(child, cursor, childTop);
                cursor += child.subtreeWidth + horizontalGap;
            }
        } else {
            const columnHeight = item.children.reduce((sum, child) => sum + child.subtreeHeight, 0)
                + (item.children.length - 1) * verticalGap;
            let cursor = top + item.height / 2 - columnHeight / 2;
            const childLeft = left + item.width + horizontalGap;
            for (const child of item.children) {
                place(child, childLeft, cursor);
                cursor += child.subtreeHeight + verticalGap;
            }
        }
    }

    place(metrics, rootLeft, rootTop);
    return placements;
}
