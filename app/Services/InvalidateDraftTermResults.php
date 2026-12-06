<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\Exam;
use App\Models\Result;
use App\Models\Term;

class InvalidateDraftTermResults
{
    public function fromExam(Exam $exam): void
    {
        $term = $exam->term;
        if (! $term) return;

        $affectedTermIds = Term::query()
            ->where('academic_year_id', $term->academic_year_id)
            ->where('sort_order', '>=', $term->sort_order)
            ->pluck('id');
        $examIds = Exam::query()
            ->where('section_id', $exam->section_id)
            ->whereIn('term_id', $affectedTermIds)
            ->pluck('id');

        $deletedCount = Result::query()
            ->whereIn('exam_id', $examIds)
            ->where('status', 'draft')
            ->delete();

        if ($deletedCount > 0) {
            AuditEvent::record('exam.draft_results_invalidated', $exam, [
                'academic_year_id' => $term->academic_year_id,
                'source_term_id' => $term->id,
                'affected_term_ids' => $affectedTermIds->all(),
                'section_id' => $exam->section_id,
                'affected_exam_ids' => $examIds->all(),
                'deleted_results_count' => $deletedCount,
                'reason' => 'Exam marks returned for correction',
            ]);
        }
    }
}
