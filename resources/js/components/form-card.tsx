import React, { useState } from 'react';
import { router } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Switch } from '@/components/ui/switch';
import { Label } from '@/components/ui/label';
import EmployeeMappingTable from '@/components/employee-mapping'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
  ChevronDown,
  ChevronRight,
  FileText,
  FolderOpen,
  Settings,
  RefreshCw,
  FileDown,
  Replace,
  Clock,
  CheckCircle2,
  XCircle,
  Loader2,
  MoreHorizontal,
  Users
} from 'lucide-react';
import SectionCard from './section-card';
import MoreActionsMenu from './more-actions-menu';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/components/ui/tooltip';
import { toast } from 'sonner';
import { api } from '@/libs/api';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select';

interface Field {
  id: string;
  field_name: string;
  field_label: string;
  field_type: string;
  field_maxlength?: number | null;
  field_maxsize?: number | null;
  field_autofillvalue?: string | null;
  ismandatory: boolean;
  tabular_section_id?: string | null;
}

interface TabularSection {
  id: string;
  section_name: string;
  section_label: string;
}

interface FormCardProps {
  employeeColumns?: string[];
  form: {
    id: string;
    form_link_name: string;
    form_name: string;
    form_description: string;
    iscustom: boolean;
    isVisible: boolean;
    is_sync_enabled: boolean;
    folder_group_mode: 'default' | 'field';
    folder_group_field_id: string | null;
    folder_group_fields: {
      id: string;
      field_name: string;
      field_label: string;
    }[];
    tabular_sections: TabularSection[];
    fields: Field[];
    // Sync status fields
    last_sync_at: string | null;
    last_sync_records_count: number | null;
    last_sync_status: 'success' | 'failed' | 'in_progress' | null;
    employee_mapping?: {
      total: number;
      items: {
        local_field: string;
        local_field_type: string;
        zoho_field: string;
        label: string;
        is_required: boolean;
        type_label?: string;
      }[];
      zohoFields: {
        id: string;
        field_name: string;
        field_label: string;
        field_type: string;
        ismandatory: boolean;
      }[];
    } | null;
  };
  isSyncing: boolean;
  isSyncingFiles?: boolean;
  onSync: (formId: string) => void;
  onSyncFiles?: (formLinkName: string) => void;
  onPullFiles?: (formLinkName: string, formName: string) => void;
  onSyncEmployees?: () => void;
}

// Helper to format relative time
function formatRelativeTime(dateString: string | null): string {
  if (!dateString) return 'Chưa đồng bộ';
  
  const date = new Date(dateString);
  const now = new Date();
  const diffMs = now.getTime() - date.getTime();
  const diffMins = Math.floor(diffMs / 60000);
  const diffHours = Math.floor(diffMins / 60);
  const diffDays = Math.floor(diffHours / 24);
  
  if (diffMins < 1) return 'Vừa xong';
  if (diffMins < 60) return `${diffMins} phút trước`;
  if (diffHours < 24) return `${diffHours} giờ trước`;
  if (diffDays < 7) return `${diffDays} ngày trước`;
  
  return date.toLocaleDateString('vi-VN', { 
    day: '2-digit', 
    month: '2-digit', 
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit'
  });
}

// Sync status badge component
function SyncStatusBadge({ status, lastSyncAt, recordsCount }: { 
  status: 'success' | 'failed' | 'in_progress' | null;
  lastSyncAt: string | null;
  recordsCount: number | null;
}) {
  if (!status && !lastSyncAt) {
    return (
      <Badge variant="outline" className="text-xs gap-1 text-muted-foreground">
        <Clock className="h-3 w-3" />
        Chưa đồng bộ
      </Badge>
    );
  }

  if (status === 'in_progress') {
    return (
      <Badge variant="secondary" className="text-xs gap-1 bg-blue-100 text-blue-700 dark:bg-blue-900 dark:text-blue-300">
        <Loader2 className="h-3 w-3 animate-spin" />
        Đang đồng bộ...
      </Badge>
    );
  }

  if (status === 'failed') {
    return (
      <TooltipProvider>
        <Tooltip>
          <TooltipTrigger asChild>
            <Badge variant="destructive" className="text-xs gap-1">
              <XCircle className="h-3 w-3" />
              Thất bại
            </Badge>
          </TooltipTrigger>
          <TooltipContent>
            <p>Lần đồng bộ cuối thất bại</p>
            {lastSyncAt && <p className="text-xs text-muted-foreground">{formatRelativeTime(lastSyncAt)}</p>}
          </TooltipContent>
        </Tooltip>
      </TooltipProvider>
    );
  }

  // Success status
  return (
    <TooltipProvider>
      <Tooltip>
        <TooltipTrigger asChild>
          <Badge variant="outline" className="text-xs gap-1 bg-green-50 text-green-700 border-green-200 dark:bg-green-900/20 dark:text-green-400 dark:border-green-800">
            <CheckCircle2 className="h-3 w-3" />
            {formatRelativeTime(lastSyncAt)}
          </Badge>
        </TooltipTrigger>
        <TooltipContent>
          <p>Đồng bộ thành công</p>
          {recordsCount !== null && <p className="text-xs">{recordsCount} records</p>}
          {lastSyncAt && (
            <p className="text-xs text-muted-foreground">
              {new Date(lastSyncAt).toLocaleString('vi-VN')}
            </p>
          )}
        </TooltipContent>
      </Tooltip>
    </TooltipProvider>
  );
}

export default function FormCard({ form, isSyncing, isSyncingFiles, onSync, onSyncFiles, onPullFiles, onSyncEmployees }: FormCardProps) {
  const [isExpanded, setIsExpanded] = useState(false);
  const [sectionsExpanded, setSectionsExpanded] = useState(true);
  const [fieldsExpanded, setFieldsExpanded] = useState(true);
  const [employeeMappingExpanded, setEmployeeMappingExpanded] = useState(true);
  const [isTogglingSync, setIsTogglingSync] = useState(false);
  const [isSavingFolderConfig, setIsSavingFolderConfig] = useState(false);

  const handleToggleSync = async () => {
    setIsTogglingSync(true);
    try {
      const response = await api.post(`/zoho-people-mapping/forms/${form.id}/toggle-sync`);
      
      if (response.ok) {
        const newStatus = !form.is_sync_enabled;
        toast.success(
          newStatus ? 'Đã bật đồng bộ file' : 'Đã tắt đồng bộ file',
          { description: form.form_name }
        );
        // Reload page to get updated form data
        router.reload({ preserveScroll: true });
      } else {
        toast.error('Không thể cập nhật trạng thái');
      }
    } catch (error) {
      toast.error('Không thể cập nhật trạng thái');
    } finally {
      setIsTogglingSync(false);
    }
  };

  const handleFolderConfigChange = async (value: string) => {
    setIsSavingFolderConfig(true);
    try {
      const mode = value === 'default' ? 'default' : 'field';
      const payload: Record<string, any> = { mode };
      if (mode === 'field') {
        payload.field_id = value;
      }

      const response = await api.post(`/zoho-people-mapping/forms/${form.id}/folder-config`, payload);
      if (response.ok) {
        toast.success('Đã lưu cấu hình folder', { description: form.form_name });
        // Reload to reflect latest config
        router.reload({ preserveScroll: true });
      } else {
        toast.error('Không thể lưu cấu hình folder');
      }
    } catch (error) {
      toast.error('Không thể lưu cấu hình folder');
    } finally {
      setIsSavingFolderConfig(false);
    }
  };

  return (
    <Card className="overflow-hidden">
      <CardHeader className="pb-3">
        <div className="flex items-center justify-between">
          <div className="flex items-center gap-3 flex-1 min-w-0">
            <Button
              variant="ghost"
              size="sm"
              className="h-6 w-6 p-0 hover:bg-muted"
              onClick={() => setIsExpanded(!isExpanded)}
            >
              {isExpanded ? (
                <ChevronDown className="h-4 w-4" />
              ) : (
                <ChevronRight className="h-4 w-4" />
              )}
            </Button>

            <div className="flex-1 min-w-0">
              <CardTitle className="flex items-center gap-2 text-base">
                <FileText className="h-4 w-4 flex-shrink-0" />
                <span className="truncate">{form.form_name}</span>
              </CardTitle>
              <CardDescription className="text-sm">
                <span className="font-mono text-xs">{form.form_link_name}</span>
                {form.form_description && (
                  <span className="ml-2">• {form.form_description}</span>
                )}
              </CardDescription>
            </div>
          </div>

          {/* Desktop Actions */}
          <div className="hidden sm:flex items-center gap-2 flex-shrink-0">
            {/* Folder grouping select */}
            {form.folder_group_fields && form.folder_group_fields.length > 0 && (
              <div className="flex items-center gap-2 mr-2">
                <span className="text-[11px] font-medium text-muted-foreground">
                  Folder lưu files:
                </span>
                <Select
                  defaultValue={form.folder_group_field_id ?? 'default'}
                  onValueChange={handleFolderConfigChange}
                  disabled={isSavingFolderConfig}
                >
                  <SelectTrigger className="h-8 text-xs min-w-[230px] justify-between">
                    <SelectValue placeholder="Chọn field để nhóm folder" />
                  </SelectTrigger>
                  <SelectContent>
                    <SelectItem value="default">
                      <div className="flex flex-col">
                        <span className="text-xs font-medium">
                          Mặc định: Form / Year / Nhân viên
                        </span>
                      </div>
                    </SelectItem>
                    {form.folder_group_fields.map((field) => (
                      <SelectItem key={field.id} value={field.id}>
                        <div className="flex flex-col">
                          <span className="text-xs font-medium">
                            Theo field: {field.field_name}
                          </span>
                          <span className="text-[11px] text-muted-foreground">
                            Form / Year / {field.field_name}
                          </span>
                        </div>
                      </SelectItem>
                    ))}
                  </SelectContent>
                </Select>
              </div>
            )}

            {/* Sync Enabled Toggle */}
            <TooltipProvider>
              <Tooltip>
                <TooltipTrigger asChild>
                  <div className="flex items-center gap-1.5">
                    <Switch
                      id={`sync-toggle-${form.id}`}
                      checked={form.is_sync_enabled}
                      onCheckedChange={handleToggleSync}
                      disabled={isTogglingSync}
                      className="data-[state=checked]:bg-green-500"
                    />
                    <Label 
                      htmlFor={`sync-toggle-${form.id}`} 
                      className="text-xs cursor-pointer select-none"
                    >
                      Sync
                    </Label>
                  </div>
                </TooltipTrigger>
                <TooltipContent>
                  <p>{form.is_sync_enabled ? 'Đang bật đồng bộ file' : 'Đồng bộ file đang tắt'}</p>
                  <p className="text-xs text-muted-foreground">Nhấn để {form.is_sync_enabled ? 'tắt' : 'bật'}</p>
                </TooltipContent>
              </Tooltip>
            </TooltipProvider>

            {/* Sync Status Badge */}
            <SyncStatusBadge 
              status={form.last_sync_status} 
              lastSyncAt={form.last_sync_at}
              recordsCount={form.last_sync_records_count}
            />
            
            {form.iscustom && <Badge variant="secondary" className="text-xs">Custom</Badge>}
            {form.isVisible && <Badge variant="outline" className="text-xs">Visible</Badge>}

            {/* Actions Dropdown */}
            <DropdownMenu>
              <DropdownMenuTrigger asChild>
                <Button variant="outline" size="sm" className="h-8 text-xs gap-1">
                  <MoreHorizontal className="h-3.5 w-3.5" />
                  Thao tác
                </Button>
              </DropdownMenuTrigger>
              <DropdownMenuContent align="end" className="w-48">
                {onSyncEmployees && form.form_link_name.toLowerCase() === 'employee' && (
                  <>
                    <DropdownMenuItem onClick={onSyncEmployees}>
                      <Users className="h-4 w-4 mr-2" />
                      Đồng bộ nhân viên
                    </DropdownMenuItem>
                    <DropdownMenuSeparator />
                  </>
                )}
                
                <DropdownMenuItem 
                  onClick={() => onSync(form.id)}
                  disabled={isSyncing}
                >
                  <RefreshCw className={`h-4 w-4 mr-2 ${isSyncing ? 'animate-spin' : ''}`} />
                  {isSyncing ? 'Đang đồng bộ...' : 'Đồng bộ field & section'}
                </DropdownMenuItem>

                {onSyncFiles && (
                  <DropdownMenuItem 
                    onClick={() => onSyncFiles(form.form_link_name)}
                    disabled={isSyncingFiles}
                  >
                    <RefreshCw className={`h-4 w-4 mr-2 ${isSyncingFiles ? 'animate-spin' : ''}`} />
                    {isSyncingFiles ? 'Đang đồng bộ...' : 'Đồng bộ file'}
                  </DropdownMenuItem>
                )}

                {onPullFiles && (
                  <>
                    <DropdownMenuSeparator />
                    <DropdownMenuItem onClick={() => onPullFiles(form.form_link_name, form.form_name)}>
                      <FileDown className="h-4 w-4 mr-2" />
                      Tải File
                    </DropdownMenuItem>
                  </>
                )}
              </DropdownMenuContent>
            </DropdownMenu>
          </div>

          {/* Mobile Actions */}
          <div className="flex sm:hidden">
            <MoreActionsMenu
              form={form}
              isSyncing={isSyncing}
              onSync={onSync}
              onPullFiles={onPullFiles}
            />
          </div>
        </div>
      </CardHeader>

      {isExpanded && (
        <CardContent className="pt-0 space-y-4">
          {/* Tabular Sections */}
          {form.tabular_sections.length > 0 && (
            <div>
              <div className="flex items-center gap-2 mb-3">
                <Button
                  variant="ghost"
                  size="sm"
                  className="h-6 w-6 p-0 hover:bg-muted"
                  onClick={() => setSectionsExpanded(!sectionsExpanded)}
                >
                  {sectionsExpanded ? (
                    <ChevronDown className="h-3 w-3" />
                  ) : (
                    <ChevronRight className="h-3 w-3" />
                  )}
                </Button>
                <h4 className="font-medium text-sm flex items-center gap-2">
                  <FolderOpen className="h-4 w-4" />
                  Tabular Sections ({form.tabular_sections.length})
                </h4>
              </div>

              {sectionsExpanded && (
                <div className="space-y-2 ml-4 sm:ml-6">
                  {form.tabular_sections.map((section) => (
                    <SectionCard key={section.id} section={section} />
                  ))}
                </div>
              )}
            </div>
          )}

          {/* Fields */}
          {form.fields.length > 0 && (
            <div>
              <div className="flex items-center gap-2 mb-3">
                <Button
                  variant="ghost"
                  size="sm"
                  className="h-6 w-6 p-0 hover:bg-muted"
                  onClick={() => setFieldsExpanded(!fieldsExpanded)}
                >
                  {fieldsExpanded ? (
                    <ChevronDown className="h-3 w-3" />
                  ) : (
                    <ChevronRight className="h-3 w-3" />
                  )}
                </Button>
                <h4 className="font-medium text-sm flex items-center gap-2">
                  <Settings className="h-4 w-4" />
                  File Upload Fields ({form.fields.length})
                </h4>
              </div>

              {fieldsExpanded && (
                <div className="grid gap-3 grid-cols-1 md:grid-cols-2 ml-4 sm:ml-6">
                  {form.fields.map((field) => (
                    <div key={field.id} className="p-3 border rounded-lg bg-muted/30">
                      <div className="flex items-center justify-between mb-2">
                        <span className="font-medium text-sm truncate">{field.field_name}</span>
                        {field.ismandatory && (
                          <Badge variant="destructive" className="text-xs flex-shrink-0">Required</Badge>
                        )}
                      </div>
                      <div className="text-xs text-muted-foreground space-y-1">
                        <p><span className="font-medium">Label:</span> <span className="truncate">{field.field_label}</span></p>
                        <p><span className="font-medium">Type:</span> {field.field_type}</p>
                        {field.field_maxlength && (
                          <p><span className="font-medium">Max Length:</span> {field.field_maxlength}</p>
                        )}
                        {field.field_maxsize && (
                          <p><span className="font-medium">Max Size:</span> {field.field_maxsize}</p>
                        )}
                        {field.tabular_section_id && (
                          <p>
                            <span className="font-medium">Section:</span>{' '}
                            <span className="truncate">
                              {form.tabular_sections.find(s => s.id === field.tabular_section_id)?.section_name}
                            </span>
                          </p>
                        )}
                      </div>
                    </div>
                  ))}
                </div>
              )}
            </div>
          )}
          {/* Employee Mapping (only for Employee form) */}
          {form.form_link_name.toLowerCase() === 'employee' &&
            form.employee_mapping &&
            form.employee_mapping.items &&
            form.employee_mapping.items.length > 0 &&
            form.employee_mapping.zohoFields &&
            form.employee_mapping.zohoFields.length > 0 && (
              <div>
                <div className="flex items-center gap-2 mb-3">
                  <Button
                    variant="ghost"
                    size="sm"
                    className="h-6 w-6 p-0 hover:bg-muted"
                    onClick={() => setEmployeeMappingExpanded(!employeeMappingExpanded)}
                  >
                    {employeeMappingExpanded ? (
                      <ChevronDown className="h-3 w-3" />
                    ) : (
                      <ChevronRight className="h-3 w-3" />
                    )}
                  </Button>
                  <h4 className="font-medium text-sm flex items-center gap-2">
                    <Replace className="h-4 w-4" />
                    Employee Mapping ({form.employee_mapping.total})
                  </h4>
                </div>

                {employeeMappingExpanded && (
                  <EmployeeMappingTable
                    initialMappings={form.employee_mapping.items}
                    zohoFields={form.employee_mapping.zohoFields}
                  />
                )}
              </div>
            )}


          {form.tabular_sections.length === 0 && form.fields.length === 0 && (
            <div className="text-center py-6 text-muted-foreground">
              <FileText className="h-8 w-8 mx-auto mb-2 opacity-50" />
              <p className="text-sm">Form này chưa có section hoặc field nào</p>
            </div>
          )}
        </CardContent>
      )}
    </Card>
  );
}
