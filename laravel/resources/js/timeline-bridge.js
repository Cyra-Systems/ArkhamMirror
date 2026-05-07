/**
 * D3 timeline bridge.
 *
 * Usage:
 *   <div x-data="d3Timeline()" x-init="render($wire.events)" class="h-[400px]"></div>
 *
 * `events` is a list of {id, title, occurred_at, ended_at?, category}.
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
            if (data.length === 0) return;

            const el = this.$el;
            const width = el.clientWidth || 800;
            const height = el.clientHeight || 400;
            const margin = { top: 30, right: 20, bottom: 40, left: 100 };

            const svg = d3.select(el)
                .append('svg')
                .attr('width', width)
                .attr('height', height);

            const x = d3.scaleTime()
                .domain(d3.extent(data.flatMap((d) => [d.start, d.end])))
                .range([margin.left, width - margin.right]);

            const categories = Array.from(new Set(data.map((d) => d.category || 'event')));
            const y = d3.scaleBand()
                .domain(categories)
                .range([margin.top, height - margin.bottom])
                .padding(0.2);

            svg.append('g')
                .attr('transform', `translate(0,${height - margin.bottom})`)
                .call(d3.axisBottom(x));

            svg.append('g')
                .attr('transform', `translate(${margin.left},0)`)
                .call(d3.axisLeft(y));

            svg.append('g')
                .selectAll('rect')
                .data(data)
                .join('rect')
                .attr('x', (d) => x(d.start))
                .attr('y', (d) => y(d.category || 'event'))
                .attr('width', (d) => Math.max(2, x(d.end) - x(d.start)))
                .attr('height', y.bandwidth())
                .attr('fill', '#6366f1')
                .attr('opacity', 0.8)
                .append('title')
                .text((d) => `${d.title}\n${d.start.toISOString()} → ${d.end.toISOString()}`);
        },
    };
};
