import React, { useState } from 'react';
import { router, usePage } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
  Sheet,
  SheetContent,
  SheetDescription,
  SheetFooter,
  SheetHeader,
  SheetTitle,
} from '@/components/ui/sheet';
import Oauth2ClientController from '@/actions/App/Http/Controllers/Oauth2ClientController';
import { toast } from 'sonner';

interface OAuth2CreateSidebarProps {
  isOpen: boolean;
  onClose: () => void;
}

export default function OAuth2CreateSidebar({ isOpen, onClose }: OAuth2CreateSidebarProps) {
  const { props } = usePage();
  const [form, setForm] = useState({
    service: '',
    service_slug: '',
    client_id: '',
    client_secret: '',
    authorize_url: '',
    access_token_url: '',
    refresh_token_url: '',
    revoke_token_url: '',
    scopes: '',
    status: 'active' as const,
  });
  const [isLoading, setIsLoading] = useState(false);

  const errors = (props as any).errors || {};

  function handleSubmit() {
    // Check required fields
    const requiredFields = ['service', 'service_slug', 'client_id', 'client_secret', 'authorize_url', 'access_token_url', 'refresh_token_url'];
    const missingFields = requiredFields.filter(field => !form[field as keyof typeof form]);
    
    if (missingFields.length > 0) {
      toast.error(`Vui lòng điền đầy đủ các trường bắt buộc: ${missingFields.join(', ')}`);
      return;
    }

    setIsLoading(true);
    const formData = {
      ...form,
      scopes: form.scopes ? form.scopes.split(',').map(s => s.trim()).filter(Boolean) : [],
    };

    router.post(Oauth2ClientController.store.url(), formData, {
      preserveScroll: true,
      onSuccess: (res) => {
        const flash = (res.props as any).flash;
        if (flash?.status === 'success') {
          toast.success(flash.message);
          onClose();
        }
        if (flash?.status === 'error') {
          toast.error(flash.errorMessage);
        }
      },
      onFinish: () => {
        setIsLoading(false);
        // Reset form
        setForm({
          service: '',
          service_slug: '',
          client_id: '',
          client_secret: '',
          authorize_url: '',
          access_token_url: '',
          refresh_token_url: '',
          revoke_token_url: '',
          scopes: '',
          status: 'active',
        });
      },
      onError: () => {
        setIsLoading(false);
      }
    });
  }

  function handleCancel() {
    onClose();
    // Reset form
    setForm({
      service: '',
      service_slug: '',
      client_id: '',
      client_secret: '',
      authorize_url: '',
      access_token_url: '',
      refresh_token_url: '',
      revoke_token_url: '',
      scopes: '',
      status: 'active',
    });
  }

  return (
    <Sheet open={isOpen} onOpenChange={onClose}>
      <SheetContent 
        side="right" 
        className="w-full sm:w-[400px] md:w-[500px] lg:w-[600px] h-full"
      >
        <SheetHeader>
          <SheetTitle>Tạo OAuth2 Client mới</SheetTitle>
          <SheetDescription>
            Thêm client OAuth2 mới để kết nối với các dịch vụ bên ngoài.
          </SheetDescription>
        </SheetHeader>
        
        <div className="flex-1 py-6 overflow-y-auto p-4">
          <div className="space-y-6">
            <div className="space-y-2">
              <Label htmlFor="service">Service *</Label>
              <Input
                id="service"
                value={form.service}
                onChange={(e) => setForm({ ...form, service: e.target.value })}
                placeholder="Tên dịch vụ (VD: Google Drive)"
                className={errors.service ? 'border-red-500' : ''}
              />
              {errors.service && <p className="text-sm text-red-500">{errors.service}</p>}
            </div>
            
            <div className="space-y-2">
              <Label htmlFor="service_slug">Service Slug *</Label>
              <Input
                id="service_slug"
                value={form.service_slug}
                onChange={(e) => setForm({ ...form, service_slug: e.target.value })}
                placeholder="google-drive"
                className={errors.service_slug ? 'border-red-500' : ''}
              />
              {errors.service_slug && <p className="text-sm text-red-500">{errors.service_slug}</p>}
            </div>
            
            <div className="space-y-2">
              <Label htmlFor="client_id">Client ID *</Label>
              <Input
                id="client_id"
                value={form.client_id}
                onChange={(e) => setForm({ ...form, client_id: e.target.value })}
                placeholder="Client ID từ OAuth2 provider"
                className={errors.client_id ? 'border-red-500' : ''}
              />
              {errors.client_id && <p className="text-sm text-red-500">{errors.client_id}</p>}
            </div>
            
            <div className="space-y-2">
              <Label htmlFor="client_secret">Client Secret *</Label>
              <Input
                id="client_secret"
                value={form.client_secret}
                onChange={(e) => setForm({ ...form, client_secret: e.target.value })}
                placeholder="Client Secret từ OAuth2 provider"
                className={errors.client_secret ? 'border-red-500' : ''}
              />
              {errors.client_secret && <p className="text-sm text-red-500">{errors.client_secret}</p>}
            </div>
            
            <div className="space-y-2">
              <Label htmlFor="authorize_url">Authorize URL *</Label>
              <Input
                id="authorize_url"
                value={form.authorize_url}
                onChange={(e) => setForm({ ...form, authorize_url: e.target.value })}
                placeholder="https://provider.com/oauth/authorize"
                className={errors.authorize_url ? 'border-red-500' : ''}
              />
              {errors.authorize_url && <p className="text-sm text-red-500">{errors.authorize_url}</p>}
            </div>
            
            <div className="space-y-2">
              <Label htmlFor="access_token_url">Access Token URL *</Label>
              <Input
                id="access_token_url"
                value={form.access_token_url}
                onChange={(e) => setForm({ ...form, access_token_url: e.target.value })}
                placeholder="https://provider.com/oauth/token"
                className={errors.access_token_url ? 'border-red-500' : ''}
              />
              {errors.access_token_url && <p className="text-sm text-red-500">{errors.access_token_url}</p>}
            </div>
            
            <div className="space-y-2">
              <Label htmlFor="refresh_token_url">Refresh Token URL *</Label>
              <Input
                id="refresh_token_url"
                value={form.refresh_token_url}
                onChange={(e) => setForm({ ...form, refresh_token_url: e.target.value })}
                placeholder="https://provider.com/oauth/token"
                className={errors.refresh_token_url ? 'border-red-500' : ''}
              />
              {errors.refresh_token_url && <p className="text-sm text-red-500">{errors.refresh_token_url}</p>}
            </div>
            
            <div className="space-y-2">
              <Label htmlFor="revoke_token_url">Revoke Token URL</Label>
              <Input
                id="revoke_token_url"
                value={form.revoke_token_url}
                onChange={(e) => setForm({ ...form, revoke_token_url: e.target.value })}
                placeholder="https://provider.com/oauth/revoke"
                className={errors.revoke_token_url ? 'border-red-500' : ''}
              />
              {errors.revoke_token_url && <p className="text-sm text-red-500">{errors.revoke_token_url}</p>}
            </div>
            
            <div className="space-y-2">
              <Label htmlFor="scopes">Scopes (comma separated)</Label>
              <Input
                id="scopes"
                value={form.scopes}
                onChange={(e) => setForm({ ...form, scopes: e.target.value })}
                placeholder="read, write, admin"
                className={errors.scopes ? 'border-red-500' : ''}
              />
              {errors.scopes && <p className="text-sm text-red-500">{errors.scopes}</p>}
            </div>
          </div>
        </div>
        
        <SheetFooter className="flex flex-col sm:flex-row gap-2">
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
            onClick={handleSubmit}
            disabled={isLoading || !form.service || !form.service_slug || !form.client_id || !form.client_secret || !form.authorize_url || !form.access_token_url || !form.refresh_token_url}
            className="w-full sm:w-auto"
          >
            {isLoading ? 'Đang tạo...' : 'Tạo Client'}
          </Button>
        </SheetFooter>
      </SheetContent>
    </Sheet>
  );
}
