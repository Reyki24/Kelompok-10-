@props(['variant' => 'table'])

<div class="skeleton-screen skeleton-screen--{{ $variant }}" aria-hidden="true">
    @if($variant === 'dashboard')
        <div class="skeleton-dashboard-heading">
            <span class="rh-skeleton rh-skeleton--title"></span>
            <span class="rh-skeleton rh-skeleton--button"></span>
        </div>
        <div class="skeleton-dashboard-alert">
            <span class="rh-skeleton rh-skeleton--icon"></span>
            <div class="skeleton-stack">
                <span class="rh-skeleton rh-skeleton--line"></span>
                <span class="rh-skeleton rh-skeleton--line skeleton-line-short"></span>
            </div>
        </div>
        <div class="skeleton-stat-grid">
            @for($index = 0; $index < 4; $index++)
                <div class="skeleton-card">
                    <span class="rh-skeleton rh-skeleton--icon"></span>
                    <div class="skeleton-stack">
                        <span class="rh-skeleton rh-skeleton--line skeleton-line-short"></span>
                        <span class="rh-skeleton rh-skeleton--value"></span>
                    </div>
                </div>
            @endfor
        </div>
        <div class="skeleton-card skeleton-chart-card">
            <span class="rh-skeleton rh-skeleton--line skeleton-line-short"></span>
            <div class="rh-skeleton rh-skeleton--chart"></div>
        </div>
        <div class="skeleton-card">
            <span class="rh-skeleton rh-skeleton--line skeleton-line-medium"></span>
            <x-skeleton-screen variant="table-rows" />
        </div>
    @elseif($variant === 'customer-dashboard')
        <div class="skeleton-dashboard-heading">
            <span class="rh-skeleton rh-skeleton--title"></span>
            <span class="rh-skeleton rh-skeleton--button"></span>
        </div>
        <div class="skeleton-stat-grid">
            @for($index = 0; $index < 4; $index++)
                <div class="skeleton-card">
                    <span class="rh-skeleton rh-skeleton--icon"></span>
                    <div class="skeleton-stack">
                        <span class="rh-skeleton rh-skeleton--line skeleton-line-short"></span>
                        <span class="rh-skeleton rh-skeleton--value"></span>
                    </div>
                </div>
            @endfor
        </div>
        @for($section = 0; $section < 2; $section++)
            <div class="skeleton-card">
                <span class="rh-skeleton rh-skeleton--line skeleton-line-medium"></span>
                <x-skeleton-screen variant="table-rows" />
            </div>
        @endfor
    @elseif($variant === 'transactions')
        <div class="skeleton-dashboard-heading">
            <span class="rh-skeleton rh-skeleton--title"></span>
            <span class="rh-skeleton rh-skeleton--button"></span>
        </div>
        <div class="skeleton-stat-grid">
            @for($index = 0; $index < 4; $index++)
                <div class="skeleton-card">
                    <span class="rh-skeleton rh-skeleton--icon"></span>
                    <div class="skeleton-stack">
                        <span class="rh-skeleton rh-skeleton--line skeleton-line-short"></span>
                        <span class="rh-skeleton rh-skeleton--value"></span>
                    </div>
                </div>
            @endfor
        </div>
        <div class="skeleton-card skeleton-table-card">
            <span class="rh-skeleton rh-skeleton--line skeleton-line-medium"></span>
            <div class="skeleton-toolbar">
                <span class="rh-skeleton rh-skeleton--input"></span>
                <span class="rh-skeleton rh-skeleton--input"></span>
                <span class="rh-skeleton rh-skeleton--button"></span>
            </div>
            <x-skeleton-screen variant="table-rows" />
        </div>
    @elseif($variant === 'history')
        <div class="skeleton-dashboard-heading">
            <span class="rh-skeleton rh-skeleton--title"></span>
        </div>
        <div class="skeleton-stat-grid skeleton-history-stats">
            @for($index = 0; $index < 2; $index++)
                <div class="skeleton-card">
                    <div class="skeleton-stack">
                        <span class="rh-skeleton rh-skeleton--line skeleton-line-short"></span>
                        <span class="rh-skeleton rh-skeleton--value"></span>
                    </div>
                </div>
            @endfor
        </div>
        <div class="skeleton-card skeleton-table-card">
            <div class="skeleton-toolbar">
                <span class="rh-skeleton rh-skeleton--input"></span>
                <span class="rh-skeleton rh-skeleton--input"></span>
                <span class="rh-skeleton rh-skeleton--button"></span>
            </div>
            <x-skeleton-screen variant="table-rows" />
        </div>
    @elseif($variant === 'report')
        <div class="skeleton-dashboard-heading">
            <span class="rh-skeleton rh-skeleton--title"></span>
            <span class="rh-skeleton rh-skeleton--button"></span>
        </div>
        <div class="skeleton-stat-grid">
            @for($index = 0; $index < 4; $index++)
                <div class="skeleton-card">
                    <div class="skeleton-stack">
                        <span class="rh-skeleton rh-skeleton--line skeleton-line-short"></span>
                        <span class="rh-skeleton rh-skeleton--value"></span>
                    </div>
                </div>
            @endfor
        </div>
        <div class="skeleton-card skeleton-table-card">
            <div class="skeleton-toolbar">
                <span class="rh-skeleton rh-skeleton--input"></span>
                <span class="rh-skeleton rh-skeleton--input"></span>
                <span class="rh-skeleton rh-skeleton--input"></span>
                <span class="rh-skeleton rh-skeleton--button"></span>
            </div>
            <x-skeleton-screen variant="table-rows" />
        </div>
    @elseif($variant === 'withdrawal')
        <div class="skeleton-dashboard-heading">
            <span class="rh-skeleton rh-skeleton--title"></span>
        </div>
        <div class="skeleton-withdrawal-grid">
            <div class="skeleton-card skeleton-form-card">
                <span class="rh-skeleton rh-skeleton--line skeleton-line-short"></span>
                <span class="rh-skeleton rh-skeleton--value"></span>
                <span class="rh-skeleton rh-skeleton--input"></span>
                <span class="rh-skeleton rh-skeleton--line"></span>
                <span class="rh-skeleton rh-skeleton--input"></span>
                <span class="rh-skeleton rh-skeleton--button"></span>
            </div>
            <div class="skeleton-card skeleton-table-card">
                <span class="rh-skeleton rh-skeleton--line skeleton-line-medium"></span>
                <x-skeleton-screen variant="table-rows" />
            </div>
        </div>
    @elseif($variant === 'cards')
        <div class="skeleton-dashboard-heading">
            <span class="rh-skeleton rh-skeleton--title"></span>
        </div>
        <div class="skeleton-stat-grid skeleton-card-grid">
            @for($index = 0; $index < 6; $index++)
                <div class="skeleton-card skeleton-category-card">
                    <span class="rh-skeleton rh-skeleton--icon"></span>
                    <span class="rh-skeleton rh-skeleton--line skeleton-line-medium"></span>
                    <span class="rh-skeleton rh-skeleton--value"></span>
                    <span class="rh-skeleton rh-skeleton--line"></span>
                </div>
            @endfor
        </div>
    @elseif($variant === 'form')
        <div class="skeleton-dashboard-heading">
            <span class="rh-skeleton rh-skeleton--title"></span>
        </div>
        <div class="skeleton-card skeleton-form-card">
            <div class="skeleton-form-grid">
                @for($index = 0; $index < 6; $index++)
                    <div class="skeleton-stack">
                        <span class="rh-skeleton rh-skeleton--line skeleton-line-short"></span>
                        <span class="rh-skeleton rh-skeleton--input"></span>
                    </div>
                @endfor
                <div class="skeleton-stack skeleton-form-wide">
                    <span class="rh-skeleton rh-skeleton--line skeleton-line-short"></span>
                    <span class="rh-skeleton rh-skeleton--input"></span>
                </div>
            </div>
            <span class="rh-skeleton rh-skeleton--button"></span>
        </div>
    @elseif($variant === 'profile')
        <div class="skeleton-profile">
            <div class="skeleton-card skeleton-profile-summary">
                <span class="rh-skeleton rh-skeleton--avatar"></span>
                <span class="rh-skeleton rh-skeleton--line skeleton-line-medium"></span>
                <span class="rh-skeleton rh-skeleton--line skeleton-line-short"></span>
            </div>
            <div class="skeleton-card skeleton-form-card">
                <div class="skeleton-form-grid">
                    @for($index = 0; $index < 6; $index++)
                        <div class="skeleton-stack">
                            <span class="rh-skeleton rh-skeleton--line skeleton-line-short"></span>
                            <span class="rh-skeleton rh-skeleton--input"></span>
                        </div>
                    @endfor
                    <div class="skeleton-stack skeleton-form-wide">
                        <span class="rh-skeleton rh-skeleton--line skeleton-line-short"></span>
                        <span class="rh-skeleton rh-skeleton--input"></span>
                    </div>
                </div>
                <span class="rh-skeleton rh-skeleton--button"></span>
            </div>
        </div>
    @elseif($variant === 'detail')
        <div class="skeleton-dashboard-heading">
            <span class="rh-skeleton rh-skeleton--title"></span>
            <span class="rh-skeleton rh-skeleton--button"></span>
        </div>
        <div class="skeleton-card skeleton-detail-card">
            <div class="skeleton-form-grid">
                @for($index = 0; $index < 8; $index++)
                    <div class="skeleton-stack">
                        <span class="rh-skeleton rh-skeleton--line skeleton-line-short"></span>
                        <span class="rh-skeleton rh-skeleton--value"></span>
                    </div>
                @endfor
            </div>
        </div>
    @elseif($variant === 'table-rows')
        <div class="skeleton-table" role="presentation">
            <div class="skeleton-table-row skeleton-table-header">
                @for($column = 0; $column < 5; $column++)
                    <span class="rh-skeleton rh-skeleton--line"></span>
                @endfor
            </div>
            @for($row = 0; $row < 5; $row++)
                <div class="skeleton-table-row">
                    @for($column = 0; $column < 5; $column++)
                        <span class="rh-skeleton rh-skeleton--line"></span>
                    @endfor
                </div>
            @endfor
        </div>
    @else
        <div class="skeleton-dashboard-heading">
            <span class="rh-skeleton rh-skeleton--title"></span>
            <span class="rh-skeleton rh-skeleton--button"></span>
        </div>
        <div class="skeleton-card skeleton-table-card">
            <div class="skeleton-toolbar">
                <span class="rh-skeleton rh-skeleton--input"></span>
                <span class="rh-skeleton rh-skeleton--input"></span>
                <span class="rh-skeleton rh-skeleton--button"></span>
            </div>
            <x-skeleton-screen variant="table-rows" />
        </div>
    @endif
</div>
