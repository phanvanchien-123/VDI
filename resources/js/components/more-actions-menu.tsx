import React from 'react';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { MoreHorizontal, RefreshCw, FileDown, Users } from 'lucide-react';

interface MoreActionsMenuProps {
  form: {
    id: string;
    form_link_name: string;
    form_name: string;
    iscustom: boolean;
    isVisible: boolean;
  };
  isSyncing: boolean;
  onSync: (formId: string) => void;
  onPullFiles?: (formLinkName: string, formName: string) => void;
  onSyncEmployees?: () => void;
}

export default function MoreActionsMenu({ form, isSyncing, onSync, onPullFiles, onSyncEmployees }: MoreActionsMenuProps) {
  return (
    <DropdownMenu>
      <DropdownMenuTrigger asChild>
        <Button
          variant="ghost"
          size="sm"
          className="h-8 w-8 p-0 hover:bg-muted"
        >
          <MoreHorizontal className="h-4 w-4" />
          <span className="sr-only">More actions</span>
        </Button>
      </DropdownMenuTrigger>
      <DropdownMenuContent align="end" className="w-48">
        {/* Badges */}
        {form.iscustom && (
          <DropdownMenuItem disabled className="flex items-center gap-2">
            <Badge variant="secondary" className="text-xs">Custom</Badge>
          </DropdownMenuItem>
        )}
        {form.isVisible && (
          <DropdownMenuItem disabled className="flex items-center gap-2">
            <Badge variant="outline" className="text-xs">Visible</Badge>
          </DropdownMenuItem>
        )}
        
        {/* Pull Files Action */}
        {onPullFiles && (
          <DropdownMenuItem
            onClick={() => onPullFiles(form.form_link_name, form.form_name)}
            className="flex items-center gap-2"
          >
            <FileDown className="h-3 w-3" />
            Tải File
          </DropdownMenuItem>
        )}

        {/* Sync Employees (only for Employee form) */}
        {onSyncEmployees && form.form_link_name.toLowerCase() === 'employee' && (
          <DropdownMenuItem
            onClick={() => onSyncEmployees()}
            className="flex items-center gap-2"
          >
            <Users className="h-3 w-3" />
            Đồng bộ nhân viên
          </DropdownMenuItem>
        )}
        
        {/* Sync Action */}
        <DropdownMenuItem
          onClick={() => onSync(form.id)}
          disabled={isSyncing}
          className="flex items-center gap-2"
        >
          <RefreshCw className={`h-3 w-3 ${isSyncing ? 'animate-spin' : ''}`} />
          {isSyncing ? 'Syncing...' : 'Sync Fields'}
        </DropdownMenuItem>
      </DropdownMenuContent>
    </DropdownMenu>
  );
}