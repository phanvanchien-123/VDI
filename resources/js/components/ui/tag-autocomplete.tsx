"use client"

import * as React from "react"
import { Check, ChevronsUpDown, X, Loader2 } from "lucide-react"

import { cn } from "@/lib/utils"
import { Button } from "@/components/ui/button"
import { Badge } from "@/components/ui/badge"
import { Popover, PopoverContent, PopoverTrigger } from "@/components/ui/popover"
import {
    Command,
    CommandEmpty,
    CommandGroup,
    CommandInput,
    CommandItem,
    CommandList,
} from "@/components/ui/command"
import { Tag } from "@/types/tag"

interface TagAutocompleteProps {
    selectedTagIds: number[]
    onTagsChange: (tagIds: number[]) => void
    initialTags?: Tag[]
    placeholder?: string
    searchPlaceholder?: string
    emptyMessage?: string
    className?: string
    disabled?: boolean
    multiple?: boolean
}

export function TagAutocomplete({
    selectedTagIds,
    onTagsChange,
    initialTags = [],
    placeholder = "Chọn tags...",
    searchPlaceholder = "Tìm kiếm tag...",
    emptyMessage = "Không tìm thấy tag.",
    className,
    disabled = false,
    multiple = true,
}: TagAutocompleteProps) {
    const [open, setOpen] = React.useState(false)
    const [searchQuery, setSearchQuery] = React.useState("")
    const [tags, setTags] = React.useState<Tag[]>(initialTags)
    const [isLoading, setIsLoading] = React.useState(false)
    const [selectedTags, setSelectedTags] = React.useState<Tag[]>([])
    const debounceRef = React.useRef<NodeJS.Timeout | null>(null)

    // Sync selected tags from initialTags when selectedTagIds change
    React.useEffect(() => {
        if (initialTags.length > 0) {
            const selected = initialTags.filter(tag => selectedTagIds.includes(tag.id))
            setSelectedTags(selected)
        }
    }, [selectedTagIds, initialTags])

    // Fetch tags from API
    const fetchTags = React.useCallback(async (query: string) => {
        setIsLoading(true)
        try {
            const response = await fetch(`/tags/search?q=${encodeURIComponent(query)}`)
            const data = await response.json()
            setTags(data.results || [])
        } catch (error) {
            console.error("Failed to fetch tags:", error)
            setTags([])
        } finally {
            setIsLoading(false)
        }
    }, [])

    // Debounced search
    React.useEffect(() => {
        if (debounceRef.current) {
            clearTimeout(debounceRef.current)
        }

        if (open) {
            debounceRef.current = setTimeout(() => {
                fetchTags(searchQuery)
            }, 300)
        }

        return () => {
            if (debounceRef.current) {
                clearTimeout(debounceRef.current)
            }
        }
    }, [searchQuery, open, fetchTags])

    // Initial fetch when opening
    React.useEffect(() => {
        if (open && tags.length === 0) {
            fetchTags("")
        }
    }, [open, fetchTags, tags.length])

    const handleTagToggle = (tag: Tag) => {
        let newTagIds: number[]
        let newSelectedTags: Tag[]

        if (multiple) {
            if (selectedTagIds.includes(tag.id)) {
                newTagIds = selectedTagIds.filter(id => id !== tag.id)
                newSelectedTags = selectedTags.filter(t => t.id !== tag.id)
            } else {
                newTagIds = [...selectedTagIds, tag.id]
                newSelectedTags = [...selectedTags, tag]
            }
        } else {
            newTagIds = [tag.id]
            newSelectedTags = [tag]
            setOpen(false)
        }

        setSelectedTags(newSelectedTags)
        onTagsChange(newTagIds)
    }

    const handleRemoveTag = (tagId: number) => {
        const newTagIds = selectedTagIds.filter(id => id !== tagId)
        const newSelectedTags = selectedTags.filter(t => t.id !== tagId)
        setSelectedTags(newSelectedTags)
        onTagsChange(newTagIds)
    }

    const handleClearAll = () => {
        setSelectedTags([])
        onTagsChange([])
    }

    return (
        <div className={cn("space-y-2", className)}>
            <Popover open={open} onOpenChange={setOpen}>
                <PopoverTrigger asChild>
                    <Button
                        variant="outline"
                        role="combobox"
                        aria-expanded={open}
                        disabled={disabled}
                        className="w-full justify-between h-9 text-sm font-normal"
                    >
                        <span className="truncate text-muted-foreground">
                            {selectedTags.length > 0 
                                ? `${selectedTags.length} tag đã chọn`
                                : placeholder
                            }
                        </span>
                        <ChevronsUpDown className="ml-2 h-4 w-4 shrink-0 opacity-50" />
                    </Button>
                </PopoverTrigger>
                <PopoverContent className="w-[350px] p-0" align="start">
                    <Command shouldFilter={false}>
                        <CommandInput 
                            placeholder={searchPlaceholder}
                            value={searchQuery}
                            onValueChange={setSearchQuery}
                        />
                        <CommandList>
                            {isLoading ? (
                                <div className="flex items-center justify-center py-6">
                                    <Loader2 className="h-4 w-4 animate-spin mr-2" />
                                    <span className="text-sm text-muted-foreground">Đang tải...</span>
                                </div>
                            ) : tags.length === 0 ? (
                                <CommandEmpty>{emptyMessage}</CommandEmpty>
                            ) : (
                                <CommandGroup>
                                    {tags.map((tag) => (
                                        <CommandItem
                                            key={tag.id}
                                            value={tag.name}
                                            onSelect={() => handleTagToggle(tag)}
                                            className="cursor-pointer"
                                        >
                                            <Check
                                                className={cn(
                                                    "mr-2 h-4 w-4",
                                                    selectedTagIds.includes(tag.id) ? "opacity-100" : "opacity-0"
                                                )}
                                            />
                                            <div className="flex items-center gap-2 flex-1">
                                                {tag.color_with_hash && (
                                                    <div 
                                                        className="w-3 h-3 rounded-full border border-border shrink-0"
                                                        style={{ backgroundColor: tag.color_with_hash }}
                                                    />
                                                )}
                                                <span className="truncate">{tag.name}</span>
                                                <span className="ml-auto text-xs text-muted-foreground shrink-0">
                                                    {tag.total_usage_count}
                                                </span>
                                            </div>
                                        </CommandItem>
                                    ))}
                                </CommandGroup>
                            )}
                        </CommandList>
                    </Command>
                </PopoverContent>
            </Popover>

            {/* Selected tags display */}
            {selectedTags.length > 0 && (
                <div className="flex flex-wrap gap-1">
                    {selectedTags.map(tag => (
                        <Badge 
                            key={tag.id} 
                            variant="secondary"
                            className="flex items-center gap-1 text-xs pr-1"
                        >
                            {tag.color_with_hash && (
                                <div 
                                    className="w-2 h-2 rounded-full"
                                    style={{ backgroundColor: tag.color_with_hash }}
                                />
                            )}
                            <span className="max-w-[100px] truncate">{tag.name}</span>
                            <button
                                onClick={(e) => {
                                    e.stopPropagation()
                                    handleRemoveTag(tag.id)
                                }}
                                className="ml-1 hover:bg-destructive/20 rounded-full p-0.5"
                            >
                                <X className="h-3 w-3" />
                            </button>
                        </Badge>
                    ))}
                    {selectedTags.length > 1 && (
                        <Button
                            variant="ghost"
                            size="sm"
                            onClick={handleClearAll}
                            className="h-5 px-2 text-xs text-destructive hover:text-destructive"
                        >
                            Xóa tất cả
                        </Button>
                    )}
                </div>
            )}
        </div>
    )
}

