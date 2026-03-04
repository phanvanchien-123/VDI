import { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { tags } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import { type ViewType } from '@/components/view-toggle';
import { Tag } from '@/types/tag';
import {
    TagsHeader,
    TagsToolbar,
    TagsContent,
    TagCreateSheet,
    TagActionsSheet,
    useTagsNavigation,
    type TagsPageData
} from '@/components/tags';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Tags',
        href: tags().url,
    },
];

interface TagsPageProps extends TagsPageData {}

export default function Tags({ tags, total_tags, search = '', view_type = 'grid', pagination }: TagsPageProps) {
    const [searchQuery, setSearchQuery] = useState(search);
    const [currentView, setCurrentView] = useState<ViewType>(view_type);
    const [selectedTag, setSelectedTag] = useState<Tag | null>(null);
    const [actionsSheetOpen, setActionsSheetOpen] = useState(false);
    const [createSheetOpen, setCreateSheetOpen] = useState(false);

    const {
        applySearch,
        handleViewChange,
        handleCreateTag,
        handleUpdateTag,
        handleDeleteTag
    } = useTagsNavigation();

    const handleSearch = (query: string) => {
        setSearchQuery(query);
    };

    const handleApplySearch = () => {
        applySearch(searchQuery, currentView);
    };

    const handleViewChangeWrapper = (view: ViewType) => {
        setCurrentView(view);
        handleViewChange(view);
    };

    const handleTagClick = (tag: Tag) => {
        setSelectedTag(tag);
        setActionsSheetOpen(true);
    };

    const handlePageChange = (page: number) => {
        const currentUrl = new URL(window.location.href);
        currentUrl.searchParams.set('page', page.toString());
        
        // Preserve existing query parameters
        const query: Record<string, string> = {};
        currentUrl.searchParams.forEach((value, key) => {
            query[key] = value;
        });
        
        router.get('/tags', query, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const handlePerPageChange = (perPage: number) => {
        const currentUrl = new URL(window.location.href);
        currentUrl.searchParams.set('per_page', perPage.toString());
        currentUrl.searchParams.set('page', '1'); // Reset to page 1
        
        // Preserve existing query parameters
        const query: Record<string, string> = {};
        currentUrl.searchParams.forEach((value, key) => {
            query[key] = value;
        });
        
        router.get('/tags', query, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Tags" />
            
            <div className="flex h-full flex-1 flex-col bg-background text-foreground">
                {/* Header */}
                <div className="flex items-center justify-between p-6 border-b border-border">
                   <div className="flex items-center gap-4">
                        {/* TODO: add Bulk actions */}
                    </div>
                    
                    <TagsToolbar
                        searchQuery={searchQuery}
                        onSearch={handleSearch}
                        onApplySearch={handleApplySearch}
                        currentView={currentView}
                        onViewChange={handleViewChangeWrapper}
                        onCreateTag={
                            <TagCreateSheet
                                open={createSheetOpen}
                                onOpenChange={setCreateSheetOpen}
                                onCreateTag={handleCreateTag}
                            />
                        }
                    />
                </div>

                {/* Content */}
                <div className="flex-1 flex flex-col p-6">
                    <TagsHeader totalCount={total_tags} />
                    
                    <div className="flex-1 flex flex-col" style={{ height: 'calc(100vh - 300px)' }}>
                        <TagsContent
                            tags={tags}
                            currentView={currentView}
                            onTagClick={handleTagClick}
                            searchQuery={searchQuery}
                            pagination={pagination}
                            onPageChange={handlePageChange}
                            onPerPageChange={handlePerPageChange}
                        />
                    </div>
                </div>
            </div>

            {/* Actions Sheet */}
            <TagActionsSheet
                tag={selectedTag}
                open={actionsSheetOpen}
                onOpenChange={setActionsSheetOpen}
                onUpdateTag={handleUpdateTag}
                onDeleteTag={handleDeleteTag}
            />
        </AppLayout>
    );
}
