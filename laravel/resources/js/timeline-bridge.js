/**
 * D3 timeline bridge with brush + zoom + tooltip.
 *
 * Usage:
 *   <div x-data="d3Timeline()" x-init="render($wire.events)" class="h-[400px]"></div>
 */
import * as d3 from 'd3';

window.d3Timeline = function () {
    return {
        render(events) {
            const data = (events || []).map((e) => ({
                ...e,
                start: new Date(e.occurred_at),
                end: e.ended_at ? new Date(e.ended_at) : new Date(e.occurred_at),
            }));
            const el = this.$el;
            el.innerHTML = '';
            if (data.length === 0) {
                el.innerHTML = '<p class="p-4 text-sm text-zinc-500">No events to display.</p>';
                return;
            }

            const width = el.clientWidth || 800;
            const height = el.clientHeight || 400;
            const margin = { top: 30, right: 20, bottom: 80, left: 140 };
            const focusHeight = height - margin.top - margin.bottom - 30;

            const svg = d3.select(el)
                .append('svg')
                .attr('width', width)
                .attr('height', height);

            const xExtent = d3.extent(data.flatMap((d) => [d.start, d.end]));
            const x = d3.scaleTime().domain(xExtent).range([margin.left, width - margin.right]);
            const x2 = x.copy();

            const categories = Array.from(new Set(data.map((d) => d.category || 'event')));
            const y = d3.scaleBand()
                .domain(categories)
                .range([margin.top, margin.top + focusHeight])
                .padding(0.2);

            const colors = d3.scaleOrdinal(d3.schemeTableau10).domain(categories);

            const xAxis = svg.append('g')
                .attr('transform', `translate(0,${margin.top + focusHeight})`)
                .call(d3.axisBottom(x));

            svg.append('g')
                .attr('transform', `translate(${margin.left},0)`)
                .call(d3.axisLeft(y));

            // Tooltip
            const tooltip = d3.select(el)
                .append('div')
                .style('position', 'absolute')
                .style('pointer-events', 'none')
                .style('opacity', '0')
                .style('background', 'rgba(15,15,30,0.92)')
                .style('color', '#fff')
                .style('padding', '6px 8px')
                .style('font-size', '11px')
                .style('border-radius', '4px')
                .style('z-index', '20');

            const focus = svg.append('g').attr('class', 'focus');
            const bars = focus.append('g')
                .selectAll('rect')
                .data(data)
                .join('rect')
                .attr('y', (d) => y(d.category || 'event'))
                .attr('height', y.bandwidth())
                .attr('fill', (d) => colors(d.category || 'event'))
                .attr('opacity', 0.85)
                .on('mouseenter', (event, d) => {
                    tooltip.html(`<div><strong>${escapeHtml(d.title)}</strong></div>`
                        + `<div>${d.start.toISOString()}${d.end.getTime() !== d.start.getTime() ? ' → ' + d.end.toISOString() : ''}</div>`
                        + `<div style="opacity:0.7">${d.category || ''}</div>`)
                        .style('opacity', '1');
                })
                .on('mousemove', (event) => {
                    const [mx, my] = d3.pointer(event, el);
                    tooltip.style('left', (mx + 10) + 'px').style('top', (my + 10) + 'px');
                })
                .on('mouseleave', () => tooltip.style('opacity', '0'));

            // Brush context underneath the focus area
            const contextHeight = 30;
            const x3 = x.copy();
            const ctxY = (margin.top + focusHeight) + 28;
            const context = svg.append('g')
                .attr('class', 'context')
                .attr('transform', `translate(0,${ctxY})`);

            context.selectAll('rect')
                .data(data)
                .join('rect')
                .attr('x', (d) => x3(d.start))
                .attr('width', (d) => Math.max(1, x3(d.end) - x3(d.start)))
                .attr('y', 0)
                .attr('height', contextHeight)
                .attr('fill', (d) => colors(d.category || 'event'))
                .attr('opacity', 0.5);

            const brush = d3.brushX()
                .extent([[margin.left, 0], [width - margin.right, contextHeight]])
                .on('brush end', ({ selection }) => {
                    const range = selection ? selection.map(x3.invert) : xExtent;
                    x.domain(range);
                    update();
                });
            context.append('g').call(brush).call(brush.move, x.range());

            const zoom = d3.zoom()
                .scaleExtent([1, 50])
                .translateExtent([[0, 0], [width, height]])
                .extent([[margin.left, margin.top], [width - margin.right, margin.top + focusHeight]])
                .on('zoom', ({ transform }) => {
                    x.domain(transform.rescaleX(x2).domain());
                    update();
                });

            svg.append('rect')
                .attr('class', 'zoom')
                .attr('x', margin.left)
                .attr('y', margin.top)
                .attr('width', width - margin.right - margin.left)
                .attr('height', focusHeight)
                .attr('fill', 'none')
                .attr('pointer-events', 'all')
                .call(zoom);

            update();

            function update() {
                bars
                    .attr('x', (d) => x(d.start))
                    .attr('width', (d) => Math.max(1, x(d.end) - x(d.start)));
                xAxis.call(d3.axisBottom(x));
            }

            function escapeHtml(s) {
                return String(s).replace(/[&<>"']/g, (c) => ({
                    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
                }[c]));
            }
        },
    };
};
