import { FolderHeaderProps } from './types';

export function FolderHeader({ currentFolder, onBackClick }: FolderHeaderProps) {
    return (
        <div className="flex items-center gap-4">
            {!currentFolder.is_root && (
                <button
                    onClick={onBackClick}
                    className="flex items-center gap-2 text-muted-foreground hover:text-foreground cursor-pointer"
                >
                    <svg className="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M15 19l-7-7 7-7" />
                    </svg>
                    Quay lại
                </button>
            )}
            {/* Optional: Add folder name display if needed */}
            {/* <h1 className="text-2xl font-bold text-foreground">
                {currentFolder.name}
            </h1> */}
        </div>
    );
}
