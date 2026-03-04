import { router } from '@inertiajs/react';
import { ViewType } from '@/components/view-toggle';
import { TagFormData } from '@/types/tag';

export function useTagsNavigation() {
    const applySearch = (searchQuery: string, currentView: ViewType) => {
        const query: Record<string, string> = {};
        if (searchQuery) query.search = searchQuery;
        if (currentView) query.view_type = currentView;
        // Reset to page 1 when applying new search/filters
        query.page = '1';
        
        router.get('/tags', query, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const handleViewChange = (view: ViewType) => {
        router.get('/tags', { view_type: view }, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const handleCreateTag = (data: TagFormData) => {
        router.post('/tags', data, {
            onSuccess: () => {
                router.reload();
            },
        });
    };

    const handleUpdateTag = (id: number, data: TagFormData) => {
        router.put(`/tags/${id}`, data, {
            onSuccess: () => {
                router.reload();
            },
        });
    };

    const handleDeleteTag = (id: number) => {
        router.delete(`/tags/${id}`, {
            onSuccess: () => {
                router.reload();
            },
        });
    };

    return {
        applySearch,
        handleViewChange,
        handleCreateTag,
        handleUpdateTag,
        handleDeleteTag
    };
}
