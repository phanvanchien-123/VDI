import React, { useState } from 'react';
import { Head, router, usePage } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import oauth2Routes from '@/routes/oauth2';
import { type BreadcrumbItem } from '@/types';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Plus, Key, CheckCircle2 } from 'lucide-react';
import OAuth2ClientCard from '@/components/oauth2-client-card';
import OAuth2CreateSidebar from '@/components/oauth2-create-sidebar';
import OAuth2DetailsSidebar from '@/components/oauth2-details-sidebar';
import { toast } from 'sonner';
import Oauth2ClientController from '@/actions/App/Http/Controllers/Oauth2ClientController';

type Client = {
  id: number;
  service: string;
  service_slug: string;
  client_id: string;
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
};

interface PageProps {
  clients: Client[];
}

const breadcrumbs: BreadcrumbItem[] = [
  {
    title: 'OAuth2',
    href: oauth2Routes.index().url,
  },
];

export default function OAuth2Page({ clients }: PageProps) {
  const { props } = usePage();
  const [isCreateSidebarOpen, setIsCreateSidebarOpen] = useState(false);
  const [isDetailsSidebarOpen, setIsDetailsSidebarOpen] = useState(false);
  const [selectedClient, setSelectedClient] = useState<Client | null>(null);

  const errors = (props as any).errors || {};
  const connectedCount = clients.filter(c => c.access_token).length;

  function handleViewDetails(client: Client) {
    setSelectedClient(client);
    setIsDetailsSidebarOpen(true);
  }

  function handleEdit(client: Client) {
    setSelectedClient(client);
    setIsDetailsSidebarOpen(true);
  }

  function handleDelete(id: number) {
    if (!confirm('Delete this OAuth2 client?')) return;
    router.delete(Oauth2ClientController.destroy.url(id), { 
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
        router.reload();
      }
    });
  }

  return (
    <AppLayout breadcrumbs={breadcrumbs}>
      <Head title="OAuth2" />

      <div className="flex h-full flex-1 flex-col bg-background text-foreground">
        {/* Header */}
        <div className="flex items-center justify-between p-6 border-b border-border">
          <div className="flex items-center gap-4">
            {/* will show bulk actions */}
          </div>
          
          <div className="flex items-center gap-3">
            <Button 
              onClick={() => setIsCreateSidebarOpen(true)}
              className="flex items-center gap-2"
            >
              <Plus className="h-4 w-4" />
              Tạo Client mới
            </Button>
          </div>
        </div>

        {/* Content */}
        <div className="flex-1 p-6">
          {/* Stats */}
          <div className="flex items-center gap-4 mb-6">
            <div className="flex items-center gap-2">
              <Key className="h-5 w-5 text-muted-foreground" />
              <span className="text-sm font-medium">
                {clients.length} Clients
              </span>
            </div>
            <div className="flex items-center gap-2">
              <Badge variant="outline" className="text-xs gap-1 bg-green-50 text-green-700 border-green-200 dark:bg-green-900/20 dark:text-green-400 dark:border-green-800">
                <CheckCircle2 className="h-3 w-3" />
                {connectedCount} Connected
              </Badge>
              <Badge variant="outline" className="text-xs">
                {clients.length - connectedCount} Not Connected
              </Badge>
            </div>
          </div>

          {/* Clients List */}
          <div className="space-y-4">
            {clients.length === 0 ? (
              <div className="text-center py-12">
                <Key className="h-12 w-12 text-muted-foreground mx-auto mb-4" />
                <h3 className="text-lg font-medium mb-2">Chưa có OAuth2 client nào</h3>
                <p className="text-muted-foreground text-center mb-4">
                  Tạo OAuth2 client đầu tiên để kết nối với các dịch vụ bên ngoài
                </p>
                <Button onClick={() => setIsCreateSidebarOpen(true)}>
                  <Plus className="h-4 w-4 mr-2" />
                  Tạo Client đầu tiên
                </Button>
              </div>
            ) : (
              <div className="space-y-3">
                {clients.map((client) => (
                  <OAuth2ClientCard
                    key={client.id}
                    client={client}
                    onViewDetails={handleViewDetails}
                    onEdit={handleEdit}
                    onDelete={handleDelete}
                  />
                ))}
              </div>
            )}
          </div>
        </div>
      </div>

      {/* Sidebars */}
      <OAuth2CreateSidebar
        isOpen={isCreateSidebarOpen}
        onClose={() => setIsCreateSidebarOpen(false)}
      />

      <OAuth2DetailsSidebar
        isOpen={isDetailsSidebarOpen}
        onClose={() => setIsDetailsSidebarOpen(false)}
        client={selectedClient}
        onEdit={handleEdit}
        onDelete={handleDelete}
      />
    </AppLayout>
  );
}


