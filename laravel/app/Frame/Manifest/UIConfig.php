<?php

declare(strict_types=1);

namespace App\Frame\Manifest;

final class UIConfig
{
    /**
     * @param  list<array<string,mixed>>  $listFilters
     * @param  list<array<string,mixed>>  $listColumns
     * @param  list<array<string,mixed>>  $bulkActions
     * @param  list<array<string,mixed>>  $rowActions
     * @param  list<array<string,mixed>>  $actions
     */
    public function __construct(
        public readonly bool $hasCustomUi = false,
        public readonly string $idField = 'id',
        public readonly bool $selectable = true,
        public readonly ?string $listEndpoint = null,
        public readonly ?string $detailEndpoint = null,
        public readonly array $listFilters = [],
        public readonly array $listColumns = [],
        public readonly array $bulkActions = [],
        public readonly array $rowActions = [],
        public readonly ?array $primaryAction = null,
        public readonly array $actions = [],
    ) {}

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return [
            'has_custom_ui' => $this->hasCustomUi,
            'id_field' => $this->idField,
            'selectable' => $this->selectable,
            'list_endpoint' => $this->listEndpoint,
            'detail_endpoint' => $this->detailEndpoint,
            'list_filters' => $this->listFilters,
            'list_columns' => $this->listColumns,
            'bulk_actions' => $this->bulkActions,
            'row_actions' => $this->rowActions,
            'primary_action' => $this->primaryAction,
            'actions' => $this->actions,
        ];
    }
}
