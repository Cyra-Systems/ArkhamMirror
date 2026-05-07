<?php

declare(strict_types=1);

namespace App\Modules\Ach\Services;

use App\Modules\Ach\Models\Matrix;
use Barryvdh\DomPDF\Facade\Pdf;

/**
 * Renders a self-contained ACH report HTML and converts to PDF via DomPDF.
 */
final class AchReportService
{
    public function __construct(
        private readonly AchScorer $scorer,
        private readonly AchAnalytics $analytics,
    ) {}

    public function html(Matrix $matrix): string
    {
        $matrix->loadMissing(['hypotheses', 'evidence', 'ratings']);
        $scores = $this->scorer->calculate($matrix);
        $diagnosticity = $this->analytics->diagnosticity($matrix);

        $rows = $matrix->evidence->sortBy('row_index')->values();
        $cols = $matrix->hypotheses->sortBy('column_index')->values();
        $ratingsByCell = [];
        foreach ($matrix->ratings as $r) {
            $ratingsByCell[$r->hypothesis_id.'|'.$r->evidence_id] = $r->rating?->value;
        }

        $html = '<!doctype html><html><head><meta charset="utf-8"><style>'
            .'body{font-family:DejaVu Sans,sans-serif;font-size:11pt;color:#111}'
            .'h1{font-size:18pt;border-bottom:2px solid #444;padding-bottom:4px}'
            .'h2{font-size:13pt;border-bottom:1px solid #aaa;margin-top:18pt}'
            .'table{border-collapse:collapse;width:100%;font-size:9pt}'
            .'th,td{border:1px solid #888;padding:4pt;vertical-align:top;text-align:left}'
            .'th{background:#eee}'
            .'.center{text-align:center}'
            .'.score{font-family:monospace}'
            .'.lead{background:#dff5e1}'
            .'</style></head><body>';
        $html .= '<h1>ACH Report — '.e($matrix->name).'</h1>';
        $html .= '<p><strong>Question:</strong> '.e($matrix->question).'</p>';
        if ($matrix->description) {
            $html .= '<p>'.nl2br(e($matrix->description)).'</p>';
        }

        $html .= '<h2>Hypothesis ranking</h2>';
        $html .= '<table><thead><tr><th>Rank</th><th>Hypothesis</th><th>Inconsistencies</th><th>Weighted</th><th>Normalized</th></tr></thead><tbody>';
        foreach ($scores as $s) {
            $h = $cols->firstWhere('id', $s['hypothesis_id']);
            $cls = $s['rank'] === 1 ? ' class="lead"' : '';
            $html .= '<tr'.$cls.'>'
                .'<td class="center">'.$s['rank'].'</td>'
                .'<td>'.e($h?->title ?? $s['hypothesis_id']).'</td>'
                .'<td class="center">'.$s['inconsistency_count'].'</td>'
                .'<td class="score">'.number_format($s['weighted_score'], 3).'</td>'
                .'<td class="score">'.number_format($s['normalized_score'], 1).'</td>'
                .'</tr>';
        }
        $html .= '</tbody></table>';

        $html .= '<h2>Matrix</h2><table><thead><tr><th>Evidence ↓ / Hypotheses →</th>';
        foreach ($cols as $h) {
            $html .= '<th>'.e($h->title).'</th>';
        }
        $html .= '</tr></thead><tbody>';
        foreach ($rows as $e) {
            $html .= '<tr><td>'.e($e->description).'</td>';
            foreach ($cols as $h) {
                $val = $ratingsByCell[$h->id.'|'.$e->id] ?? '—';
                $html .= '<td class="center">'.e((string) $val).'</td>';
            }
            $html .= '</tr>';
        }
        $html .= '</tbody></table>';

        if ($diagnosticity) {
            $html .= '<h2>Diagnostic evidence</h2>';
            $html .= '<table><thead><tr><th>Evidence</th><th>Diagnosticity</th></tr></thead><tbody>';
            foreach ($diagnosticity as $d) {
                $html .= '<tr><td>'.e($d['description']).'</td><td class="score">'.number_format($d['diagnosticity'], 3).'</td></tr>';
            }
            $html .= '</tbody></table>';
        }

        $html .= '<p style="margin-top:24pt;font-size:9pt;color:#666">Generated '.now()->toIso8601String().' by Shattered.</p>';
        $html .= '</body></html>';

        return $html;
    }

    public function pdfBytes(Matrix $matrix): string
    {
        return Pdf::loadHTML($this->html($matrix))->output();
    }
}
