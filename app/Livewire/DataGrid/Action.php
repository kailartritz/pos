<?php

namespace App\Livewire\DataGrid;

use Closure;
use Illuminate\Support\Collection;

/**
 * Something a person can do from a data grid.
 *
 * - Action::row(): a button on each row that runs on that row.
 * - Action::bulk(): a toolbar button that runs on the checked rows.
 * - Action::link(): a row link to another page, e.g. an edit page.
 * - Action::toolbarLink(): a toolbar button that opens another page and uses no rows, e.g. a create page.
 *
 * A row or bulk action runs handle(). Its rows always come from the grid's own query, never
 * from the browser, and it is refused unless authorize() allows it. confirm() and fields()
 * open a popup first.
 */
class Action
{
    public const string ScopeRow = 'row';

    public const string ScopeBulk = 'bulk';

    public const string ScopeLink = 'link';

    public const string ScopeToolbarLink = 'toolbar-link';

    private ?string $icon = null;

    private string|Closure|null $confirm = null;

    /** @var list<ActionField> */
    private array $fields = [];

    private ?Closure $visible = null;

    private ?Closure $authorize = null;

    private ?Closure $handle = null;

    private ?Closure $url = null;

    private function __construct(
        public readonly string $scope,
        public readonly string $key,
        public readonly string $label,
    ) {}

    public static function row(string $key, string $label): self
    {
        return new self(self::ScopeRow, $key, $label);
    }

    public static function bulk(string $key, string $label): self
    {
        return new self(self::ScopeBulk, $key, $label);
    }

    /**
     * @param  Closure(mixed): string  $url  the link for a row
     */
    public static function link(string $key, string $label, Closure $url): self
    {
        $action = new self(self::ScopeLink, $key, $label);
        $action->url = $url;

        return $action;
    }

    /**
     * A toolbar button that opens this page. It comes first in the toolbar and never runs on rows.
     */
    public static function toolbarLink(string $key, string $label, string $url): self
    {
        $action = new self(self::ScopeToolbarLink, $key, $label);
        $action->url = fn (): string => $url;

        return $action;
    }

    /**
     * Show a row action as an x-icon-button with this icon instead of a text button.
     */
    public function icon(string $icon): self
    {
        $this->icon = $icon;

        return $this;
    }

    /**
     * Ask for confirmation first. A closure receives the number of rows the action will run on.
     *
     * @param  string|Closure(int): string  $message
     */
    public function confirm(string|Closure $message): self
    {
        $this->confirm = $message;

        return $this;
    }

    /**
     * Ask for these values in a popup first. handle() receives them, validated.
     *
     * @param  list<ActionField>  $fields
     */
    public function fields(array $fields): self
    {
        $this->fields = $fields;

        return $this;
    }

    /**
     * Only offer a row or link action on rows where this returns true. Running it on any other row is refused.
     *
     * @param  Closure(mixed): bool  $visible
     */
    public function visible(Closure $visible): self
    {
        $this->visible = $visible;

        return $this;
    }

    /**
     * Who may use the action. It is hidden and refused (403) when this returns false.
     *
     * @param  Closure(): bool  $authorize
     */
    public function authorize(Closure $authorize): self
    {
        $this->authorize = $authorize;

        return $this;
    }

    /**
     * What the action does. Receives the rows and the popup's validated values, and may return
     * a success message to show above the grid.
     *
     * @param  Closure(Collection<int, mixed>, array<string, mixed>): ?string  $handle
     */
    public function handle(Closure $handle): self
    {
        $this->handle = $handle;

        return $this;
    }

    public function iconName(): ?string
    {
        return $this->icon;
    }

    public function isAllowed(): bool
    {
        return $this->authorize === null || ($this->authorize)() === true;
    }

    public function isVisibleFor(mixed $row): bool
    {
        return $this->visible === null || ($this->visible)($row) === true;
    }

    public function needsPopup(): bool
    {
        return $this->confirm !== null || $this->fields !== [];
    }

    public function confirmMessage(int $rowCount): ?string
    {
        return $this->confirm instanceof Closure ? ($this->confirm)($rowCount) : $this->confirm;
    }

    /**
     * @return list<ActionField>
     */
    public function popupFields(): array
    {
        return $this->fields;
    }

    public function urlFor(mixed $row = null): string
    {
        return $this->url !== null ? ($this->url)($row) : '#';
    }

    /**
     * @param  Collection<int, mixed>  $rows
     * @param  array<string, mixed>  $input
     */
    public function run(Collection $rows, array $input): ?string
    {
        return $this->handle !== null ? ($this->handle)($rows, $input) : null;
    }
}
