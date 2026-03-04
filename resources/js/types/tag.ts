export interface Tag {
    id: number;
    name: string;
    description?: string;
    color_hex?: string;
    color_with_hash: string;
    file_count: number;
    folder_count: number;
    total_usage_count: number;
    created_at: string;
    metadata: Record<string, any>;
}

export interface TagFormData {
    name: string;
    description?: string;
    color_hex?: string;
    metadata?: Record<string, any>;
}

export interface TagResponse {
    tags: Tag[];
    total_tags: number;
    search?: string;
    view_type: 'grid' | 'list';
}

export interface TagSearchResponse {
    query: string;
    results: Tag[];
    total: number;
}
