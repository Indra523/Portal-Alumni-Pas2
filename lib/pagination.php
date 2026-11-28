<?php
/**
 * =====================================================
 * PAGINATION HELPER
 * Portal Alumni SMK Pasundan 2 Bandung
 * =====================================================
 */

class Pagination {
    public int $total;
    public int $per_page;
    public int $current_page;
    public int $total_pages;
    public int $offset;
    public ?string $base_url;
    public string $query_param = 'page';

    public function __construct(int $total, int $per_page = 20, ?string $base_url = null) {
        $this->total = $total;
        $this->per_page = $per_page;
        $this->current_page = max(1, (int) ($_GET[$this->query_param] ?? 1));
        $this->total_pages = max(1, (int) ceil($total / $per_page));

        // Ensure current page doesn't exceed total
        if ($this->current_page > $this->total_pages) {
            $this->current_page = $this->total_pages;
        }

        $this->offset = ($this->current_page - 1) * $this->per_page;
        $this->base_url = $base_url ?? $this->getCurrentUrlWithoutPage();
    }

    /**
     * Get current URL without page parameter
     */
    private function getCurrentUrlWithoutPage(): string {
        $url = $_SERVER['REQUEST_URI'] ?? '/';
        $url = parse_url($url, PHP_URL_PATH);
        $query = $_GET;
        unset($query[$this->query_param]);
        if (!empty($query)) {
            $url .= '?' . http_build_query($query);
        }
        return $url;
    }

    /**
     * Build URL for a specific page
     */
    public function url(int $page): string {
        $separator = str_contains($this->base_url, '?') ? '&' : '?';
        return $this->base_url . $separator . $this->query_param . '=' . $page;
    }

    /**
     * Generate numbered pagination HTML
     */
    public function render(): string {
        if ($this->total_pages <= 1) {
            return '';
        }

        $html = '<nav class="flex items-center justify-center gap-1 mt-6" aria-label="Pagination">';

        // Previous button
        if ($this->current_page > 1) {
            $html .= '<a href="' . e($this->url($this->current_page - 1)) . '"
                        class="px-3 py-2 rounded-lg border border-gray-300 bg-white text-gray-700 hover:bg-gray-50 transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                     </a>';
        } else {
            $html .= '<span class="px-3 py-2 rounded-lg border border-gray-200 bg-gray-50 text-gray-400 cursor-not-allowed">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                     </span>';
        }

        // Page numbers
        $start = max(1, $this->current_page - 2);
        $end = min($this->total_pages, $this->current_page + 2);

        if ($start > 1) {
            $html .= '<a href="' . e($this->url(1)) . '" class="px-3 py-2 rounded-lg border border-gray-300 bg-white text-gray-700 hover:bg-blue-50 hover:border-blue-500 hover:text-blue-600 transition-colors">1</a>';
            if ($start > 2) {
                $html .= '<span class="px-2 text-gray-400">...</span>';
            }
        }

        for ($i = $start; $i <= $end; $i++) {
            if ($i === $this->current_page) {
                $html .= '<span class="px-3 py-2 rounded-lg bg-blue-600 text-white font-medium">' . $i . '</span>';
            } else {
                $html .= '<a href="' . e($this->url($i)) . '"
                            class="px-3 py-2 rounded-lg border border-gray-300 bg-white text-gray-700 hover:bg-blue-50 hover:border-blue-500 hover:text-blue-600 transition-colors">' . $i . '</a>';
            }
        }

        if ($end < $this->total_pages) {
            if ($end < $this->total_pages - 1) {
                $html .= '<span class="px-2 text-gray-400">...</span>';
            }
            $html .= '<a href="' . e($this->url($this->total_pages)) . '"
                        class="px-3 py-2 rounded-lg border border-gray-300 bg-white text-gray-700 hover:bg-blue-50 hover:border-blue-500 hover:text-blue-600 transition-colors">' . $this->total_pages . '</a>';
        }

        // Next button
        if ($this->current_page < $this->total_pages) {
            $html .= '<a href="' . e($this->url($this->current_page + 1)) . '"
                        class="px-3 py-2 rounded-lg border border-gray-300 bg-white text-gray-700 hover:bg-gray-50 transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                     </a>';
        } else {
            $html .= '<span class="px-3 py-2 rounded-lg border border-gray-200 bg-gray-50 text-gray-400 cursor-not-allowed">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                     </span>';
        }

        $html .= '</nav>';

        return $html;
    }

    /**
     * Get info text
     */
    public function info(): string {
        if ($this->total === 0) {
            return 'Menampilkan 0 dari 0 data';
        }
        $from = $this->offset + 1;
        $to = min($this->offset + $this->per_page, $this->total);
        return "Menampilkan {$from} - {$to} dari {$this->total} data";
    }
}

/**
 * Simple pagination function
 */
function paginate(int $total, int $per_page = 20, ?string $base_url = null): Pagination {
    return new Pagination($total, $per_page, $base_url);
}
