<?php
/**
 * Paginator - توليد روابط الصفحات بطلاقة
 *
 * خفيف جداً، بدون تبعيات، يدعم:
 * - روابط سابقة/تالية
 * - أرقام الصفحات مع ellipsis
 * - معلومات meta (from, to, total)
 * - توافق مع Bootstrap
 *
 * @package ZFast\System\Support
 */

namespace ZFast\System\Support;

final class Paginator
{
    public int    $currentPage;
    public int    $perPage;
    public int    $total;
    public int    $lastPage;
    public int    $from;
    public int    $to;
    public bool   $hasMore;
    public string $urlPattern;

    public function __construct(int $total, int $perPage = 15, int $currentPage = 1, string $urlPattern = '?page={page}')
    {
        $this->total      = max(0, $total);
        $this->perPage    = max(1, $perPage);
        $this->currentPage = max(1, min($currentPage, $this->getLastPage() ?: 1));
        $this->urlPattern = $urlPattern;

        $this->lastPage = $this->getLastPage();
        $this->from     = $this->total === 0 ? 0 : ($this->currentPage - 1) * $this->perPage + 1;
        $this->to       = min($this->currentPage * $this->perPage, $this->total);
        $this->hasMore  = $this->currentPage < $this->lastPage;
    }

    private function getLastPage(): int
    {
        return max(1, (int)ceil($this->total / $this->perPage));
    }

    /**
     * هل توجد صفحة سابقة؟
     */
    public function hasPrevious(): bool
    {
        return $this->currentPage > 1;
    }

    /**
     * هل توجد صفحة تالية؟
     */
    public function hasNext(): bool
    {
        return $this->currentPage < $this->lastPage;
    }

    /**
     * URL للصفحة السابقة
     */
    public function previousUrl(): ?string
    {
        if (!$this->hasPrevious()) return null;
        return $this->url($this->currentPage - 1);
    }

    /**
     * URL للصفحة التالية
     */
    public function nextUrl(): ?string
    {
        if (!$this->hasNext()) return null;
        return $this->url($this->currentPage + 1);
    }

    /**
     * URL لصفحة معينة
     */
    public function url(int $page): string
    {
        return str_replace('{page}', (string)$page, $this->urlPattern);
    }

    /**
     * الحصول على روابط الصفحات (مع ellipsis)
     *
     * @param int $onEachSide  عدد الروابط على كل جانب من الصفحة الحالية
     * @return array<int, array{page: int|null, url: string|null, active: bool}>
     */
    public function links(int $onEachSide = 2): array
    {
        $links = [];

        if ($this->lastPage <= 1) {
            return $links;
        }

        $start = max(1, $this->currentPage - $onEachSide);
        $end   = min($this->lastPage, $this->currentPage + $onEachSide);

        // الصفحة الأولى + ellipsis
        if ($start > 1) {
            $links[] = ['page' => 1, 'url' => $this->url(1), 'active' => false];
            if ($start > 2) {
                $links[] = ['page' => null, 'url' => null, 'active' => false];
            }
        }

        // الصفحات المتوسطة
        for ($i = $start; $i <= $end; $i++) {
            $links[] = [
                'page'   => $i,
                'url'    => $this->url($i),
                'active' => $i === $this->currentPage,
            ];
        }

        // ellipsis + الصفحة الأخيرة
        if ($end < $this->lastPage) {
            if ($end < $this->lastPage - 1) {
                $links[] = ['page' => null, 'url' => null, 'active' => false];
            }
            $links[] = ['page' => $this->lastPage, 'url' => $this->url($this->lastPage), 'active' => false];
        }

        return $links;
    }

    /**
     * توليد HTML للـ pagination (Bootstrap-like)
     */
    public function render(int $onEachSide = 2): string
    {
        $links = $this->links($onEachSide);

        if (empty($links)) return '';

        $html = '<nav aria-label="Pagination"><ul class="pagination">';

        // السابق
        if ($this->hasPrevious()) {
            $html .= '<li class="page-item"><a class="page-link" href="' . $this->previousUrl() . '">&laquo; السابق</a></li>';
        } else {
            $html .= '<li class="page-item disabled"><span class="page-link">&laquo; السابق</span></li>';
        }

        // أرقام الصفحات
        foreach ($links as $link) {
            if ($link['page'] === null) {
                $html .= '<li class="page-item disabled"><span class="page-link">…</span></li>';
            } elseif ($link['active']) {
                $html .= '<li class="page-item active"><span class="page-link">' . $link['page'] . '</span></li>';
            } else {
                $html .= '<li class="page-item"><a class="page-link" href="' . $link['url'] . '">' . $link['page'] . '</a></li>';
            }
        }

        // التالي
        if ($this->hasNext()) {
            $html .= '<li class="page-item"><a class="page-link" href="' . $this->nextUrl() . '">التالي &raquo;</a></li>';
        } else {
            $html .= '<li class="page-item disabled"><span class="page-link">التالي &raquo;</span></li>';
        }

        $html .= '</ul></nav>';
        return $html;
    }

    /**
     * تحويل لمصفوفة (للـ APIs)
     */
    public function toArray(): array
    {
        return [
            'current_page' => $this->currentPage,
            'per_page'     => $this->perPage,
            'total'        => $this->total,
            'last_page'    => $this->lastPage,
            'from'         => $this->from,
            'to'           => $this->to,
            'has_more'     => $this->hasMore,
            'links'        => $this->links(),
        ];
    }
}
