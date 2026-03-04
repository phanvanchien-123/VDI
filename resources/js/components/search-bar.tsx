import { Search } from 'lucide-react';
import { useEffect } from 'react';
import { Input } from '@/components/ui/input';

interface SearchBarProps {
    value: string;
    onChange: (value: string) => void;
    onSearch?: () => void;
    placeholder?: string;
}

export function SearchBar({ value, onChange, onSearch, placeholder = "Tìm kiếm theo tên..." }: SearchBarProps) {
    // Trigger search-as-you-type with debounce
    useEffect(() => {
        const id = setTimeout(() => {
            onSearch?.();
        }, 300);
        return () => clearTimeout(id);
    }, [value]);

    const handleKeyDown = (e: React.KeyboardEvent<HTMLInputElement>) => {
        if (e.key === 'Enter' && onSearch) {
            onSearch();
        }
    };

    const handleSearchClick = () => {
        if (onSearch) {
            onSearch();
        }
    };

    return (
        <div className="relative flex-1 max-w-md">
            <Search
                className="absolute left-3 top-1/2 transform -translate-y-1/2 h-4 w-4 text-muted-foreground cursor-pointer hover:text-foreground transition-colors"
                onClick={handleSearchClick}
            />
            <Input
                type="text"
                placeholder={placeholder}
                value={value}
                onChange={(e) => onChange(e.target.value)}
                onKeyDown={handleKeyDown}
                className="pl-10 pr-4 bg-background text-foreground border-input"
            />
        </div>
    );
}
