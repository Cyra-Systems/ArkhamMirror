/**
 * Cytoscape bridge for the graph shard.
 *
 * Usage:
 *   <div x-data="cyGraph()" x-init="render($wire.elements)" class="h-[600px]"></div>
 *
 * Click a node to highlight its 1-hop neighborhood; double-click resets.
 */
import cytoscape from 'cytoscape';
import fcose from 'cytoscape-fcose';

cytoscape.use(fcose);

window.cyGraph = function () {
    return {
        cy: null,
        render(elements) {
            // Clear any prior render so Livewire updates re-mount cleanly.
            this.$el.innerHTML = '';
            const cy = cytoscape({
                container: this.$el,
                elements,
                wheelSensitivity: 0.2,
                layout: { name: 'fcose', animate: false, randomize: false, nodeSeparation: 70 },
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
                            'border-width': 0,
                            'transition-property': 'background-color, border-color, border-width, opacity',
                            'transition-duration': 150,
                        },
                    },
                    {
                        selector: 'node[type = "person"]',
                        style: { 'background-color': '#16a34a' },
                    },
                    {
                        selector: 'node[type = "organization"]',
                        style: { 'background-color': '#0ea5e9' },
                    },
                    {
                        selector: 'node[type = "location"]',
                        style: { 'background-color': '#f59e0b' },
                    },
                    {
                        selector: 'node[type = "event"]',
                        style: { 'background-color': '#a855f7' },
                    },
                    {
                        selector: 'node:selected',
                        style: { 'border-color': '#facc15', 'border-width': 3 },
                    },
                    {
                        selector: 'node.faded, edge.faded',
                        style: { 'opacity': 0.15 },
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
            this.cy = cy;

            cy.on('tap', 'node', (evt) => {
                const node = evt.target;
                const neighborhood = node.closedNeighborhood();
                cy.elements().not(neighborhood).addClass('faded');
                neighborhood.removeClass('faded');
            });
            cy.on('dbltap', () => cy.elements().removeClass('faded'));
            cy.on('tap', (evt) => {
                if (evt.target === cy) {
                    cy.elements().removeClass('faded');
                }
            });
        },
        fit() {
            this.cy?.fit();
        },
        layout(name = 'fcose') {
            this.cy?.layout({ name, animate: true }).run();
        },
    };
};
