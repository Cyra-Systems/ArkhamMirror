/**
 * Cytoscape bridge for the graph shard.
 *
 * Usage in Blade/Livewire:
 *
 *   <div x-data="cyGraph()" x-init="render($wire.elements)" class="h-[600px]"></div>
 *
 * `elements` is the {nodes:[], edges:[]} payload from /api/graph/elements.
 */
import cytoscape from 'cytoscape';
import fcose from 'cytoscape-fcose';

cytoscape.use(fcose);

window.cyGraph = function () {
    return {
        cy: null,
        render(elements) {
            this.cy = cytoscape({
                container: this.$el,
                elements,
                layout: { name: 'fcose', animate: false },
                style: [
                    {
                        selector: 'node',
                        style: {
                            'background-color': '#6366f1',
                            'label': 'data(label)',
                            'color': '#1f2937',
                            'font-size': '11px',
                            'text-valign': 'bottom',
                            'text-margin-y': 4,
                        },
                    },
                    {
                        selector: 'edge',
                        style: {
                            'curve-style': 'bezier',
                            'target-arrow-shape': 'triangle',
                            'line-color': '#9ca3af',
                            'target-arrow-color': '#9ca3af',
                            'width': 'mapData(weight, 0, 5, 1, 4)',
                        },
                    },
                ],
            });
        },
    };
};
