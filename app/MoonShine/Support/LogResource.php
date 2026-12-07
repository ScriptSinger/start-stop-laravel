<?php

declare(strict_types=1);

namespace App\MoonShine\Support;

use App\Support\JsonLogReader;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use MoonShine\Contracts\Core\DependencyInjection\CoreContract;
use MoonShine\Contracts\Core\DependencyInjection\FieldsContract;
use MoonShine\Contracts\Core\TypeCasts\DataCasterContract;
use MoonShine\Contracts\Core\TypeCasts\DataWrapperContract;
use MoonShine\Crud\QueryTags\QueryTag;
use MoonShine\Crud\Resources\CrudResource;
use MoonShine\Support\Enums\Action;
use MoonShine\Support\Enums\SortDirection;
use MoonShine\Support\ListOf;
use SplPriorityQueue;

/**
 * Read-only admin resource over a daily JSON log (see JsonLogReader):
 * filters, status tabs, sorting and paging come from MoonShine, the rows from
 * the log files. Subclasses define the reader, pages and fields.
 *
 * @extends CrudResource<CoreContract, array<string, mixed>>
 */
abstract class LogResource extends CrudResource
{
    protected string $sortColumn = 'time_sort';

    protected SortDirection $sortDirection = SortDirection::DESC;

    protected int $itemsPerPage = 50;

    abstract protected function reader(): JsonLogReader;

    protected function defaultFile(): ?string
    {
        return null;
    }

    protected function activeActions(): ListOf
    {
        return new ListOf(Action::class, [Action::VIEW]);
    }

    public function getCaster(): DataCasterContract
    {
        return new LogEntryCaster;
    }

    public function getItems(): LengthAwarePaginator
    {
        $filters = $this->getFilterParams();
        if (empty($filters['file']) && ($file = $this->defaultFile())) {
            $filters['file'] = $file;
        }

        // "Hide my IP" excludes whichever address the admin is browsing from.
        if (filter_var($filters['hide_my_ip'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $filters['exclude_ip'] = trim(($filters['exclude_ip'] ?? '').' '.request()->ip());
        }

        $activeTag = null;
        /** @var QueryTag $tag */
        foreach ($this->getQueryTags() as $tag) {
            if ($tag->isActive()) {
                $activeTag = $tag->getUri() === 'all' ? null : $tag;
                break;
            }
        }

        [$column, $direction] = $this->prepareOrder();
        $pageName = $this->getQueryParamName('page');
        $page = max($this->getPaginatorPage(), 1);
        $limit = $page * $this->getItemsPerPage();
        $descending = $direction === 'desc';
        $queue = new class($descending) extends SplPriorityQueue
        {
            public function __construct(private bool $descending) {}

            public function compare(mixed $priority1, mixed $priority2): int
            {
                $comparison = $priority1[0] <=> $priority2[0];
                if ($comparison !== 0) {
                    return $this->descending ? -$comparison : $comparison;
                }

                return $priority1[1] <=> $priority2[1];
            }
        };
        $queue->setExtractFlags(SplPriorityQueue::EXTR_BOTH);
        $count = 0;
        foreach ($this->reader()->stream($filters) as $row) {
            if ($activeTag && $activeTag->apply(collect([$row]))->isEmpty()) {
                continue;
            }
            $priority = [$row[$column] ?? null, $count];
            if ($queue->count() === $limit && $queue->compare($priority, $queue->top()['priority']) >= 0) {
                $count++;

                continue;
            }
            $queue->insert(['row' => $row, 'order' => $count], $priority);
            $count++;
            if ($queue->count() > $limit) {
                $queue->extract();
            }
        }

        $rows = array_column(iterator_to_array($queue, false), 'data');
        usort($rows, function (array $a, array $b) use ($column, $descending): int {
            $comparison = ($a['row'][$column] ?? null) <=> ($b['row'][$column] ?? null);

            return $comparison === 0 ? $a['order'] <=> $b['order'] : ($descending ? -$comparison : $comparison);
        });
        $rows = collect($rows)->map(fn (array $item): array => $item['row']);

        return (new LengthAwarePaginator(
            $rows->forPage($page, $this->getItemsPerPage())->values(),
            $count,
            $this->getItemsPerPage(),
            $page,
            ['path' => Paginator::resolveCurrentPath(), 'pageName' => $pageName],
        ))->appends($this->getQueryParams()->except($pageName)->toArray());
    }

    public function findItem(bool $orFail = false): ?DataWrapperContract
    {
        $row = $this->reader()->find((string) $this->getItemID());

        if ($row === null) {
            $orFail && abort(404);

            return null;
        }

        return $this->getCaster()->cast($row);
    }

    public function massDelete(array $ids): void
    {
        //
    }

    public function delete(DataWrapperContract $item, ?FieldsContract $fields = null): bool
    {
        return false;
    }

    public function save(DataWrapperContract $item, ?FieldsContract $fields = null): DataWrapperContract
    {
        return $item;
    }
}
