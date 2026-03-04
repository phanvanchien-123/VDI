import React, { useState } from 'react';
import { router } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Badge } from '@/components/ui/badge';
import {
  Sheet,
  SheetContent,
  SheetDescription,
  SheetFooter,
  SheetHeader,
  SheetTitle,
} from '@/components/ui/sheet';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Edit, Trash2, MoreHorizontal } from 'lucide-react';
import Oauth2ClientController from '@/actions/App/Http/Controllers/Oauth2ClientController';
import { toast } from 'sonner';

interface OAuth2DetailsSidebarProps {
  isOpen: boolean;
  onClose: () => void;
  client: {
    id: number;
    service: string;
    service_slug: string;
    client_id: string;
    client_secret?: string;
    authorize_url: string;
    access_token_url: string;
    refresh_token_url: string;
    revoke_token_url?: string | null;
    scopes?: string | string[] | null;
    access_token?: string | null;
    refresh_token?: string | null;
    expires_at?: string | null;
    status: 'active' | 'revoked' | 'expired';
    created_at: string;
  } | null;
  onEdit: (client: any) => void;
  onDelete: (id: number) => void;
}

export default function OAuth2DetailsSidebar({ 
  isOpen, 
  onClose, 
  client, 
  onEdit, 
  onDelete 
}: OAuth2DetailsSidebarProps) {
  const [isEditing, setIsEditing] = useState(false);
  const [editForm, setEditForm] = useState({
    service: '',
    service_slug: '',
    client_id: '',
    client_secret: '',
    authorize_url: '',
    access_token_url: '',
    refresh_token_url: '',
    revoke_token_url: '',
    scopes: '',
  });
  const [isLoading, setIsLoading] = useState(false);

  // Helper to convert scopes (array or string) to string for display/editing
  function scopesToString(scopes: string | string[] | null | undefined): string {
    if (!scopes) return '';
    if (Array.isArray(scopes)) return scopes.join(', ');
    return scopes;
  }

  React.useEffect(() => {
    if (client) {
      setEditForm({
        service: client.service,
        service_slug: client.service_slug,
        client_id: client.client_id,
        client_secret: client.client_secret || '',
        authorize_url: client.authorize_url,
        access_token_url: client.access_token_url,
        refresh_token_url: client.refresh_token_url,
        revoke_token_url: client.revoke_token_url || '',
        scopes: scopesToString(client.scopes),
      });
    }
  }, [client]);

  function getStatusColor(status: string) {
    switch (status) {
      case 'active': return 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-300';
      case 'revoked': return 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-300';
      case 'expired': return 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-300';
      default: return 'bg-gray-100 text-gray-800 dark:bg-gray-900 dark:text-gray-300';
    }
  }

  function handleSave() {
    if (!client) return;

    setIsLoading(true);
    const formData = {
      ...editForm,
      scopes: editForm.scopes ? editForm.scopes.split(',').map(s => s.trim()).filter(Boolean) : [],
    };

    router.put(Oauth2ClientController.update.url(client.id), formData, {
      preserveScroll: true,
      onSuccess: (res) => {
        const flash = (res.props as any).flash;
        if (flash?.status === 'success') {
          toast.success(flash.message);
        }
        if (flash?.status === 'error') {
          toast.error(flash.errorMessage);
        }
      },
      onFinish: () => {
        setIsLoading(false);
        setIsEditing(false);
        onClose();
      },
      onError: () => {
        setIsLoading(false);
      }
    });
  }

  function handleCancel() {
    setIsEditing(false);
    if (client) {
      setEditForm({
        service: client.service,
        service_slug: client.service_slug,
        client_id: client.client_id,
        client_secret: client.client_secret || '',
        authorize_url: client.authorize_url,
        access_token_url: client.access_token_url,
        refresh_token_url: client.refresh_token_url,
        revoke_token_url: client.revoke_token_url || '',
        scopes: scopesToString(client.scopes),
      });
    }
  }

  function handleDelete() {
    if (!client) return;
    if (!confirm('Delete this OAuth2 client?')) return;
    
    router.delete(`/oauth2/${client.id}`, { 
      preserveScroll: true,
      onSuccess: () => {
        router.reload();
      },
      onFinish: () => onClose()
    });
  }

  function handleClose() {
    setIsEditing(false);
    onClose();
  }

  if (!client) return null;

  return (
    <Sheet open={isOpen} onOpenChange={handleClose}>
      <SheetContent 
        side="right" 
        className="w-full sm:w-[400px] md:w-[500px] lg:w-[600px] h-full"
      >
        <SheetHeader>
          <div className="flex items-center justify-between">
            <div>
              <SheetTitle className="flex items-center gap-2">
                <span>Chi Tiết</span>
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
                    <DropdownMenuItem onClick={() => setIsEditing(true)}>
                      <Edit className="h-3 w-3 mr-2" />
                      Chỉnh sửa
                    </DropdownMenuItem>
                    <DropdownMenuItem 
                      onClick={handleDelete}
                      className="text-destructive focus:text-destructive"
                    >
                      <Trash2 className="h-3 w-3 mr-2" />
                      Xóa Client
                    </DropdownMenuItem>
                  </DropdownMenuContent>
                </DropdownMenu>
              </SheetTitle>
            </div>
          </div>
        </SheetHeader>
        
        <div className="flex-1 py-6 overflow-y-auto p-4">
          {isEditing ? (
            <div className="space-y-6">
              <div className="space-y-2">
                <Label htmlFor="edit-service">Service</Label>
                <Input
                  id="edit-service"
                  value={editForm.service}
                  onChange={(e) => setEditForm({ ...editForm, service: e.target.value })}
                />
              </div>
              
              <div className="space-y-2">
                <Label htmlFor="edit-service_slug">Service Slug</Label>
                <Input
                  id="edit-service_slug"
                  value={editForm.service_slug}
                  onChange={(e) => setEditForm({ ...editForm, service_slug: e.target.value })}
                />
              </div>
              
              <div className="space-y-2">
                <Label htmlFor="edit-client_id">Client ID</Label>
                <Input
                  id="edit-client_id"
                  value={editForm.client_id}
                  onChange={(e) => setEditForm({ ...editForm, client_id: e.target.value })}
                />
              </div>
              
              <div className="space-y-2">
                <Label htmlFor="edit-client_secret">Client Secret</Label>
                <Input
                  id="edit-client_secret"
                  value={editForm.client_secret}
                  onChange={(e) => setEditForm({ ...editForm, client_secret: e.target.value })}
                />
              </div>
              
              <div className="space-y-2">
                <Label htmlFor="edit-authorize_url">Authorize URL</Label>
                <Input
                  id="edit-authorize_url"
                  value={editForm.authorize_url}
                  onChange={(e) => setEditForm({ ...editForm, authorize_url: e.target.value })}
                />
              </div>
              
              <div className="space-y-2">
                <Label htmlFor="edit-access_token_url">Access Token URL</Label>
                <Input
                  id="edit-access_token_url"
                  value={editForm.access_token_url}
                  onChange={(e) => setEditForm({ ...editForm, access_token_url: e.target.value })}
                />
              </div>
              
              <div className="space-y-2">
                <Label htmlFor="edit-refresh_token_url">Refresh Token URL</Label>
                <Input
                  id="edit-refresh_token_url"
                  value={editForm.refresh_token_url}
                  onChange={(e) => setEditForm({ ...editForm, refresh_token_url: e.target.value })}
                />
              </div>
              
              <div className="space-y-2">
                <Label htmlFor="edit-revoke_token_url">Revoke Token URL</Label>
                <Input
                  id="edit-revoke_token_url"
                  value={editForm.revoke_token_url}
                  onChange={(e) => setEditForm({ ...editForm, revoke_token_url: e.target.value })}
                />
              </div>
              
              <div className="space-y-2">
                <Label htmlFor="edit-scopes">Scopes</Label>
                <Input
                  id="edit-scopes"
                  value={editForm.scopes}
                  onChange={(e) => setEditForm({ ...editForm, scopes: e.target.value })}
                />
              </div>
            </div>
          ) : (
            <div className="space-y-6">
              {/* Basic Information */}
              <div className="space-y-4">
                <h3 className="text-lg font-semibold text-foreground border-b border-border pb-2">
                  Thông tin cơ bản
                </h3>
                
                <div className="grid gap-4">
                  <div className="space-y-2">
                    <Label className="text-sm font-medium text-foreground">Service</Label>
                    <div className="p-3 bg-muted rounded-lg">
                      <p className="text-sm font-medium">{client.service}</p>
                      <p className="text-xs text-muted-foreground mt-1">{client.service_slug}</p>
                    </div>
                  </div>
                  
                  <div className="space-y-2">
                    <Label className="text-sm font-medium text-foreground">Client ID</Label>
                    <div className="p-3 bg-muted rounded-lg">
                      <p className="text-sm font-mono break-all">{client.client_id}</p>
                    </div>
                  </div>
                  
                  <div className="space-y-2">
                    <Label className="text-sm font-medium text-foreground">Client Secret</Label>
                    <div className="p-3 bg-muted rounded-lg">
                      <p className="text-sm font-mono break-all">{client.client_secret}</p>
                    </div>
                  </div>
                </div>
              </div>

              {/* OAuth2 URLs */}
              <div className="space-y-4">
                <h3 className="text-lg font-semibold text-foreground border-b border-border pb-2">
                  OAuth2 URLs
                </h3>
                
                <div className="grid gap-4">
                  <div className="space-y-2">
                    <Label className="text-sm font-medium text-foreground">Authorize URL</Label>
                    <div className="p-3 bg-muted rounded-lg">
                      <p className="text-sm break-all">{client.authorize_url}</p>
                    </div>
                  </div>
                  
                  <div className="space-y-2">
                    <Label className="text-sm font-medium text-foreground">Access Token URL</Label>
                    <div className="p-3 bg-muted rounded-lg">
                      <p className="text-sm break-all">{client.access_token_url}</p>
                    </div>
                  </div>
                  
                  <div className="space-y-2">
                    <Label className="text-sm font-medium text-foreground">Refresh Token URL</Label>
                    <div className="p-3 bg-muted rounded-lg">
                      <p className="text-sm break-all">{client.refresh_token_url}</p>
                    </div>
                  </div>
                  
                  {client.revoke_token_url && (
                    <div className="space-y-2">
                      <Label className="text-sm font-medium text-foreground">Revoke Token URL</Label>
                      <div className="p-3 bg-muted rounded-lg">
                        <p className="text-sm break-all">{client.revoke_token_url}</p>
                      </div>
                    </div>
                  )}
                </div>
              </div>

              {/* Scopes & Permissions */}
              {client.scopes && (Array.isArray(client.scopes) ? client.scopes.length > 0 : client.scopes) && (
                <div className="space-y-4">
                  <h3 className="text-lg font-semibold text-foreground border-b border-border pb-2">
                    Scopes & Permissions
                  </h3>
                  
                  <div className="space-y-2">
                    <Label className="text-sm font-medium text-foreground">Scopes</Label>
                    <div className="p-3 bg-muted rounded-lg">
                      <p className="text-sm font-mono break-all">{scopesToString(client.scopes)}</p>
                    </div>
                  </div>
                </div>
              )}

              {/* Token Status */}
              <div className="space-y-4">
                <h3 className="text-lg font-semibold text-foreground border-b border-border pb-2">
                  Token Status
                </h3>
                
                <div className="grid gap-4">
                  <div className="p-4 bg-muted rounded-lg">
                    <div className="flex items-center justify-between mb-3">
                      <span className="text-sm font-medium">Access Token</span>
                      <span className={`px-2 py-1 rounded-full text-xs font-medium ${
                        client.access_token 
                          ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-300' 
                          : 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-300'
                      }`}>
                        {client.access_token ? 'Active' : 'Not Set'}
                      </span>
                    </div>
                    <div className="flex items-center justify-between">
                      <span className="text-sm font-medium">Refresh Token</span>
                      <span className={`px-2 py-1 rounded-full text-xs font-medium ${
                        client.refresh_token 
                          ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-300' 
                          : 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-300'
                      }`}>
                        {client.refresh_token ? 'Active' : 'Not Set'}
                      </span>
                    </div>
                    {client.expires_at && (
                      <div className="mt-3 pt-3 border-t border-border">
                        <p className="text-xs text-muted-foreground">
                          <span className="font-medium">Expires:</span> {client.expires_at}
                        </p>
                      </div>
                    )}
                  </div>
                </div>
              </div>

              {/* Metadata */}
              <div className="space-y-4">
                <h3 className="text-lg font-semibold text-foreground border-b border-border pb-2">
                  Metadata
                </h3>
                
                <div className="grid gap-4">
                  <div className="space-y-2">
                    <Label className="text-sm font-medium text-foreground">Created</Label>
                    <div className="p-3 bg-muted rounded-lg">
                      <p className="text-sm">
                        {new Date(client.created_at).toLocaleDateString('vi-VN', {
                          year: 'numeric',
                          month: 'long',
                          day: 'numeric',
                          hour: '2-digit',
                          minute: '2-digit'
                        })}
                      </p>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          )}
        </div>
        
        <SheetFooter className="flex flex-col sm:flex-row gap-2">
          {isEditing ? (
            <>
              <Button
                type="button"
                variant="outline"
                onClick={handleCancel}
                disabled={isLoading}
                className="w-full sm:w-auto"
              >
                Hủy
              </Button>
              <Button
                type="button"
                onClick={handleSave}
                disabled={isLoading}
                className="w-full sm:w-auto"
              >
                {isLoading ? 'Đang lưu...' : 'Lưu thay đổi'}
              </Button>
            </>
          ) : null}
        </SheetFooter>
      </SheetContent>
    </Sheet>
  );
}
