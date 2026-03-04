import { router } from '@inertiajs/react';
import { Folder as FolderType, File as FileType } from '@/types/folder';
import { ViewType } from '@/components/view-toggle';
import { CurrentFolder, MetaFilter } from './types';
import { api, fileApi } from '@/libs/api';

export function useFolderNavigation() {
    const handleFolderClick = (folder: FolderType) => {
        router.get(`/folder/${folder.id}`, {}, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const handleFileClick = async (file: FileType) => {
        try {
            const result = await fileApi.getSignedUrl(file.id);

            if (result.url) {
                window.open(result.url, '_blank', 'noopener,noreferrer');
            } else {
                // Fallback to storage_uri if signed URL fails
                if (file.storage_uri) {
                    window.open(file.storage_uri, '_blank', 'noopener,noreferrer');
                }
            }
        } catch (error) {
            console.error('Failed to get signed URL:', error);
            // Fallback to storage_uri on error
            if (file.storage_uri) {
                window.open(file.storage_uri, '_blank', 'noopener,noreferrer');
            }
        }
    };

    const handleBackClick = (currentFolder: CurrentFolder) => {
        if (currentFolder.parent_id) {
            router.get(`/folder/${currentFolder.parent_id}`, {}, {
                preserveState: false,
                preserveScroll: true,
            });
        } else {
            router.get('/folder', {}, {
                preserveState: false,
                preserveScroll: true,
            });
        }
    };

    const handleViewChange = (view: ViewType) => {
        router.get(window.location.pathname, { view_type: view }, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const handleTagFilterChange = (tagIds: number[]) => {
        const tagFilter = tagIds.length > 0 ? tagIds.join(',') : '';
        router.get(window.location.pathname, { tag_filter: tagFilter }, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const handleTagChange = async (itemId: number, itemType: 'folder' | 'file', tagIds: number[]) => {
        try {
            const response = await api.post('/folder/assign-tags', {
                item_id: itemId,
                item_type: itemType,
                tag_ids: tagIds,
            });
            
            if (response.ok) {
                router.reload();
            }
        } catch (error) {
            console.error('Error assigning tags:', error);
        }
    };

    const buildSearchQuery = (
        searchQuery: string,
        currentView: ViewType,
        selectedTagIds: number[],
        metaFilters: {
            metaZohoId: string;
            metaZohoFilename: string;
            metaZohoRecordNumber: string;
            metaZohoAddedBy: string;
            metaZohoAddedById: string;
            metaZohoModifiedBy: string;
            metaZohoModifiedById: string;
            metaDownloadLink: string;
            metaAuthorZohoId: string;
            metaAuthorZohoName: string;
            metaJson: string;
            advancedFilters: MetaFilter[];
        }
    ) => {
        const query: Record<string, string> = {};
        
        if (searchQuery) query.search = searchQuery;
        if (currentView) query.view_type = currentView;
        if (selectedTagIds.length) query.tag_filter = selectedTagIds.join(',');
        
        // Basic metadata filters
        if (metaFilters.metaZohoId) query.metadata_zohoid = metaFilters.metaZohoId;
        if (metaFilters.metaZohoFilename) query.metadata_zohofilename = metaFilters.metaZohoFilename;
        if (metaFilters.metaZohoRecordNumber) query.metadata_zohorecordnumber = metaFilters.metaZohoRecordNumber;
        if (metaFilters.metaZohoAddedBy) query.metadata_zohoaddedby = metaFilters.metaZohoAddedBy;
        if (metaFilters.metaZohoAddedById) query.metadata_zohoaddedby_id = metaFilters.metaZohoAddedById;
        if (metaFilters.metaZohoModifiedBy) query.metadata_zohomodifiedby = metaFilters.metaZohoModifiedBy;
        if (metaFilters.metaZohoModifiedById) query.metadata_zohomodifiedby_id = metaFilters.metaZohoModifiedById;
        if (metaFilters.metaDownloadLink) query.metadata_download_link = metaFilters.metaDownloadLink;
        if (metaFilters.metaAuthorZohoId) query.metadata_author_zohoid = metaFilters.metaAuthorZohoId;
        if (metaFilters.metaAuthorZohoName) query.metadata_author_zohoname = metaFilters.metaAuthorZohoName;
        if (metaFilters.metaJson) query.metadata_json = metaFilters.metaJson;
        
        // Advanced metadata filters
        const activeFilters = metaFilters.advancedFilters.filter(f => f.enabled).map(f => ({ 
            index: f.index, 
            operator: f.operator, 
            value: f.value, 
            enabled: true 
        }));
        if (activeFilters.length) query.metadata_filters = JSON.stringify(activeFilters);
        
        return query;
    };

    const applySearch = (
        searchQuery: string,
        currentView: ViewType,
        selectedTagIds: number[],
        metaFilters: Parameters<typeof buildSearchQuery>[3]
    ) => {
        const query = buildSearchQuery(searchQuery, currentView, selectedTagIds, metaFilters);
        // Reset to page 1 when applying new search/filters
        query.page = '1';
        router.get(window.location.pathname, query, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    return {
        handleFolderClick,
        handleFileClick,
        handleBackClick,
        handleViewChange,
        handleTagFilterChange,
        handleTagChange,
        buildSearchQuery,
        applySearch
    };
}
