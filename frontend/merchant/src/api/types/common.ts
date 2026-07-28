export interface PaginationMeta {
  current_page?: number;
  page_size?: number;
  total?: number;
  total_pages?: number;
  next_cursor?: string | null;
}

export interface ListResponse<T> {
  items: T[];
  meta: PaginationMeta;
}
