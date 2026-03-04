import { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { folder } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import { type ViewType } from '@/components/view-toggle';
import { 
    FolderHeader,
    FolderToolbar, 
    MetadataFilter,
    TagFilter,
    FolderContent,
    useFolderNavigation,
    type FolderPageData,
    type MetaFilter
} from '@/components/folder';

interface FolderPageProps extends FolderPageData {}     

export default function Folder({ 
    current_folder, 
    folders, 
    files, 
    available_tags,
    total_folders, 
    total_files, 
    search = '', 
    view_type = 'grid',
    tag_filter = '',
    pagination
}: FolderPageProps) {
    const [searchQuery, setSearchQuery] = useState(search);
    const [currentView, setCurrentView] = useState<ViewType>(view_type);
    const [selectedTagIds, setSelectedTagIds] = useState<number[]>(
        tag_filter ? tag_filter.split(',').map(Number) : []
    );

    const {
        handleFolderClick,
        handleFileClick,
        handleBackClick,
        handleViewChange,
        handleTagFilterChange,
        handleTagChange,
        applySearch
    } = useFolderNavigation();

    // Metadata filter states (init from URL if present)
    const params = new URLSearchParams(typeof window !== 'undefined' ? window.location.search : '');
    const [metaZohoId, setMetaZohoId] = useState<string>(params.get('metadata_zohoid') ?? '');
    const [metaZohoFilename, setMetaZohoFilename] = useState<string>(params.get('metadata_zohofilename') ?? '');
    const [metaZohoRecordNumber, setMetaZohoRecordNumber] = useState<string>(params.get('metadata_zohorecordnumber') ?? '');
    const [metaZohoAddedBy, setMetaZohoAddedBy] = useState<string>(params.get('metadata_zohoaddedby') ?? '');
    const [metaZohoAddedById, setMetaZohoAddedById] = useState<string>(params.get('metadata_zohoaddedby_id') ?? '');
    const [metaZohoModifiedBy, setMetaZohoModifiedBy] = useState<string>(params.get('metadata_zohomodifiedby') ?? '');
    const [metaZohoModifiedById, setMetaZohoModifiedById] = useState<string>(params.get('metadata_zohomodifiedby_id') ?? '');
    const [metaDownloadLink, setMetaDownloadLink] = useState<string>(params.get('metadata_download_link') ?? '');
    const [metaAuthorZohoId, setMetaAuthorZohoId] = useState<string>(params.get('metadata_author_zohoid') ?? '');
    const [metaAuthorZohoName, setMetaAuthorZohoName] = useState<string>(params.get('metadata_author_zohoname') ?? '');
    const [metaJson, setMetaJson] = useState<string>(params.get('metadata_json') ?? '');

    // Advanced metadata filters state
    type MetaFilter = { index: string; enabled: boolean; operator: 'contains'|'is'|'startsWith'|'endsWith'|'isEmpty'|'notEmpty'; value: string };
    const initialFilters: MetaFilter[] = [
        { index: 'zohoid', enabled: !!params.get('metadata_zohoid'), operator: 'is', value: params.get('metadata_zohoid') ?? '' },
        { index: 'zohofilename', enabled: !!params.get('metadata_zohofilename'), operator: 'is', value: params.get('metadata_zohofilename') ?? '' },
        { index: 'zohorecordnumber', enabled: !!params.get('metadata_zohorecordnumber'), operator: 'is', value: params.get('metadata_zohorecordnumber') ?? '' },
        { index: 'zohoaddedby', enabled: !!params.get('metadata_zohoaddedby'), operator: 'contains', value: params.get('metadata_zohoaddedby') ?? '' },
        { index: 'zohoaddedby_id', enabled: !!params.get('metadata_zohoaddedby_id'), operator: 'is', value: params.get('metadata_zohoaddedby_id') ?? '' },
        { index: 'zohomodifiedby', enabled: !!params.get('metadata_zohomodifiedby'), operator: 'contains', value: params.get('metadata_zohomodifiedby') ?? '' },
        { index: 'zohomodifiedby_id', enabled: !!params.get('metadata_zohomodifiedby_id'), operator: 'is', value: params.get('metadata_zohomodifiedby_id') ?? '' },
        { index: 'download_link', enabled: !!params.get('metadata_download_link'), operator: 'contains', value: params.get('metadata_download_link') ?? '' },
    ];
    const [metaFilters, setMetaFilters] = useState<MetaFilter[]>(initialFilters);

    // Generate breadcrumbs based on current folder path
    const generateBreadcrumbs = (): BreadcrumbItem[] => {
        const breadcrumbs: BreadcrumbItem[] = [
            {
                title: 'Tài liệu',
                href: folder().url,
            },
        ];

        // If not root folder, add current folder to breadcrumbs
        if (!current_folder.is_root) {
            breadcrumbs.push({
                title: current_folder.name,
                href: `/folder/${current_folder.id}`,
            });
        }

        return breadcrumbs;
    };

    const breadcrumbs = generateBreadcrumbs();

    // Only update local state on typing; do not auto-navigate
    const handleSearch = (query: string) => {
        setSearchQuery(query);
    };

    const handleApplySearch = () => {
        applySearch(searchQuery, currentView, selectedTagIds, {
            metaZohoId,
            metaZohoFilename,
            metaZohoRecordNumber,
            metaZohoAddedBy,
            metaZohoAddedById,
            metaZohoModifiedBy,
            metaZohoModifiedById,
            metaDownloadLink,
            metaAuthorZohoId,
            metaAuthorZohoName,
            metaJson,
            advancedFilters: metaFilters
        });
    };

    const handleViewChangeWrapper = (view: ViewType) => {
        setCurrentView(view);
        handleViewChange(view);
    };

    const handleTagFilterChangeWrapper = (tagIds: number[]) => {
        setSelectedTagIds(tagIds);
        handleTagFilterChange(tagIds);
    };

    const handlePageChange = (page: number) => {
        // Validate page number - must be at least 1 and at most last_page
        const validPage = Math.max(1, Math.min(page, pagination?.last_page ?? 1));

        const currentUrl = new URL(window.location.href);
        currentUrl.searchParams.set('page', validPage.toString());

        // Preserve existing query parameters
        const query: Record<string, string> = {};
        currentUrl.searchParams.forEach((value, key) => {
            query[key] = value;
        });

        router.get(window.location.pathname, query, {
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
        
        router.get(window.location.pathname, query, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    // Apply/Clear metadata filter
    const applyMetadataFilter = () => {
        handleApplySearch();
    };

    const clearMetadataFilter = () => {
        setMetaZohoId('');
        setMetaZohoFilename('');
        setMetaZohoRecordNumber('');
        setMetaZohoAddedBy('');
        setMetaZohoAddedById('');
        setMetaZohoModifiedBy('');
        setMetaZohoModifiedById('');
        setMetaDownloadLink('');
        setMetaAuthorZohoId('');
        setMetaAuthorZohoName('');
        setMetaFilters(initialFilters.map(f => ({ ...f, enabled: false, value: '' })));
        setMetaJson('');
        
        applySearch(searchQuery, currentView, selectedTagIds, {
            metaZohoId: '',
            metaZohoFilename: '',
            metaZohoRecordNumber: '',
            metaZohoAddedBy: '',
            metaZohoAddedById: '',
            metaZohoModifiedBy: '',
            metaZohoModifiedById: '',
            metaDownloadLink: '',
            metaAuthorZohoId: '',
            metaAuthorZohoName: '',
            metaJson: '',
            advancedFilters: initialFilters.map(f => ({ ...f, enabled: false, value: '' }))
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Tài liệu" />
            
            <div className="flex h-full flex-1 flex-col bg-background text-foreground">
                {/* Header */}
                <div className="flex items-center justify-between p-6 border-b border-border">
                    <FolderHeader
                        currentFolder={current_folder}
                        onBackClick={() => handleBackClick(current_folder)}
                    />
                    
                    <FolderToolbar
                        searchQuery={searchQuery}
                        onSearch={handleSearch}
                        onApplySearch={handleApplySearch}
                        availableTags={available_tags}
                        selectedTagIds={selectedTagIds}
                        onTagFilterChange={handleTagFilterChangeWrapper}
                        currentView={currentView}
                        onViewChange={handleViewChangeWrapper}
                        onMetadataFilter={
                            <MetadataFilter
                                metaZohoId={metaZohoId}
                                setMetaZohoId={setMetaZohoId}
                                metaZohoFilename={metaZohoFilename}
                                setMetaZohoFilename={setMetaZohoFilename}
                                metaZohoRecordNumber={metaZohoRecordNumber}
                                setMetaZohoRecordNumber={setMetaZohoRecordNumber}
                                metaZohoAddedBy={metaZohoAddedBy}
                                setMetaZohoAddedBy={setMetaZohoAddedBy}
                                metaZohoAddedById={metaZohoAddedById}
                                setMetaZohoAddedById={setMetaZohoAddedById}
                                metaZohoModifiedBy={metaZohoModifiedBy}
                                setMetaZohoModifiedBy={setMetaZohoModifiedBy}
                                metaZohoModifiedById={metaZohoModifiedById}
                                setMetaZohoModifiedById={setMetaZohoModifiedById}
                                metaDownloadLink={metaDownloadLink}
                                setMetaDownloadLink={setMetaDownloadLink}
                                metaAuthorZohoId={metaAuthorZohoId}
                                setMetaAuthorZohoId={setMetaAuthorZohoId}
                                metaAuthorZohoName={metaAuthorZohoName}
                                setMetaAuthorZohoName={setMetaAuthorZohoName}
                                metaJson={metaJson}
                                setMetaJson={setMetaJson}
                                metaFilters={metaFilters}
                                setMetaFilters={setMetaFilters}
                                onApply={applyMetadataFilter}
                                onClear={clearMetadataFilter}
                            />
                        }
                    />
                </div>

                {/* Content */}
                <div className="flex-1 flex flex-col p-6">
                    {!searchQuery && (
                        <div className="mb-6">
                            <h2 className="text-lg font-semibold text-foreground">
                                Thư mục ({total_folders})
                            </h2>
                        </div>
                    )}

                    <div className="flex-1 flex flex-col" style={{ height: 'calc(100vh - 300px)' }}>
                        <FolderContent
                            folders={folders}
                            files={files}
                            currentView={currentView}
                            availableTags={available_tags}
                            currentFolderId={current_folder.id}
                            currentFolderPath={current_folder.path}
                            onFolderClick={handleFolderClick}
                            onFileClick={handleFileClick}
                            onTagChange={handleTagChange}
                            searchQuery={searchQuery}
                            pagination={pagination}
                            onPageChange={handlePageChange}
                            onPerPageChange={handlePerPageChange}
                        />
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
