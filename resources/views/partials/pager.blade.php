@if ($paginator->hasPages())
  <div class="pager">
    @if ($paginator->onFirstPage())
      <span class="btn btn-ghost btn-sm" style="opacity:.4">Previous</span>
    @else
      <a class="btn btn-ghost btn-sm" href="{{ $paginator->previousPageUrl() }}">Previous</a>
    @endif
    <span class="btn btn-sm" style="cursor:default">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>
    @if ($paginator->hasMorePages())
      <a class="btn btn-ghost btn-sm" href="{{ $paginator->nextPageUrl() }}">Next</a>
    @else
      <span class="btn btn-ghost btn-sm" style="opacity:.4">Next</span>
    @endif
  </div>
@endif
