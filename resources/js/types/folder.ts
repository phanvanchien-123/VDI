export interface Folder {
    id: number;
    name: string;
    fileCount: number;
    path: string;
    created_at: string;
    metadata: Record<string, any>;
}

export interface File {
    id: number;
    folder_id?: number;
    name: string;
    size: string;
    mime_type: string;
    extension: string;
    is_active: boolean;
    is_image: boolean;
    is_document: boolean;
    created_at: string;
    metadata: Record<string, any>;
    storage_uri: string;
    path?: string;
    path_segments?: { id: number; name: string }[];
}

export interface CurrentFolder {
    id: number;
    name: string;
    path: string;
    is_root: boolean;
    parent_id?: number;
}

export interface FolderResponse {
    current_folder: CurrentFolder;
    folders: Folder[];
    files: File[];
    total_folders: number;
    total_files: number;
}

export interface SearchResponse {
    query: string;
    results: {
        folders: Folder[];
        files: File[];
    };
    total_folders: number;
    total_files: number;
}
