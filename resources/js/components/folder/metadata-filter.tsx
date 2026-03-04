import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Sheet, SheetContent, SheetHeader, SheetFooter, SheetTitle, SheetTrigger, SheetClose } from '@/components/ui/sheet';
import { Checkbox } from '@/components/ui/checkbox';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { ScrollArea } from '@/components/ui/scroll-area';
import { Separator } from '@/components/ui/separator';
import { Filter } from 'lucide-react';
import { MetadataFilterProps, MetaFilter } from './types';

export function MetadataFilter({
    metaZohoId,
    setMetaZohoId,
    metaZohoFilename,
    setMetaZohoFilename,
    metaZohoRecordNumber,
    setMetaZohoRecordNumber,
    metaZohoAddedBy,
    setMetaZohoAddedBy,
    metaZohoAddedById,
    setMetaZohoAddedById,
    metaZohoModifiedBy,
    setMetaZohoModifiedBy,
    metaZohoModifiedById,
    setMetaZohoModifiedById,
    metaDownloadLink,
    setMetaDownloadLink,
    metaAuthorZohoId,
    setMetaAuthorZohoId,
    metaAuthorZohoName,
    setMetaAuthorZohoName,
    metaJson,
    setMetaJson,
    metaFilters,
    setMetaFilters,
    onApply,
    onClear
}: MetadataFilterProps) {
    const [open, setOpen] = useState(false);
    
    const handleApply = () => {
        onApply();
        setOpen(false);
    };

    const handleClear = () => {
        onClear();
        setOpen(false);
    };

    // Count active filters
    const activeFiltersCount = [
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
        metaJson
    ].filter(Boolean).length + metaFilters.filter(f => f.enabled).length;

    return (
        <Sheet open={open} onOpenChange={setOpen}>
            <SheetTrigger asChild>
                <Button variant="outline" size="sm">
                    <Filter className="h-4 w-4 mr-2" />
                    Metadata
                    {activeFiltersCount > 0 && (
                        <span className="ml-2 bg-primary text-primary-foreground text-xs px-1.5 py-0.5 rounded-full">
                            {activeFiltersCount}
                        </span>
                    )}
                </Button>
            </SheetTrigger>
            <SheetContent side="right" className="w-[500px] sm:w-[600px]">
                <SheetHeader>
                    <SheetTitle>Filters</SheetTitle>
                </SheetHeader>
                <div className="flex-1 py-6 overflow-y-auto p-4">
                    <div className="space-y-4">
                        {metaFilters.map((f, idx) => (
                            <div key={f.index} className="border rounded-lg p-4">
                                <div className="flex items-center space-x-3 mb-3">
                                    <Checkbox
                                        checked={f.enabled}
                                        onCheckedChange={(checked) => {
                                            const next = [...metaFilters];
                                            next[idx] = { ...f, enabled: !!checked };
                                            setMetaFilters(next);
                                        }}
                                    />
                                    <Label className="text-sm font-medium">{f.index}</Label>
                                </div>
                                {f.enabled && (
                                    <div className="grid grid-cols-2 gap-3">
                                        <div className="space-y-2">
                                            <Label className="text-xs text-muted-foreground">Operator</Label>
                                            <Select
                                                value={f.operator}
                                                onValueChange={(val) => {
                                                    const next = [...metaFilters];
                                                    next[idx] = { ...f, operator: val as MetaFilter['operator'] };
                                                    setMetaFilters(next);
                                                }}
                                            >
                                                <SelectTrigger>
                                                    <SelectValue placeholder="Operator" />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    <SelectItem value="contains">contains</SelectItem>
                                                    <SelectItem value="is">is</SelectItem>
                                                    <SelectItem value="startsWith">startsWith</SelectItem>
                                                    <SelectItem value="endsWith">endsWith</SelectItem>
                                                    <SelectItem value="isEmpty">isEmpty</SelectItem>
                                                    <SelectItem value="notEmpty">notEmpty</SelectItem>
                                                </SelectContent>
                                            </Select>
                                        </div>
                                        <div className="space-y-2">
                                            <Label className="text-xs text-muted-foreground">Value</Label>
                                            <Input
                                                value={f.value}
                                                onChange={(e) => {
                                                    const next = [...metaFilters];
                                                    next[idx] = { ...f, value: e.target.value };
                                                    setMetaFilters(next);
                                                }}
                                                placeholder="value"
                                                disabled={f.operator === 'isEmpty' || f.operator === 'notEmpty'}
                                            />
                                        </div>
                                    </div>
                                )}
                            </div>
                        ))}
                    </div>
                </div>

                <SheetFooter className="flex flex-col sm:flex-row gap-2">
                    <Button variant="outline" onClick={handleClear}>
                            Clear All
                    </Button>
                    <Button onClick={handleApply}>
                        Apply Filters
                    </Button>
                </SheetFooter>
            </SheetContent>
        </Sheet>
    );
}
