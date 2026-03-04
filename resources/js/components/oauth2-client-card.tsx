import React, { useState } from 'react';
import { router } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { 
  Key, 
  MoreHorizontal,
  Trash2,
  Link,
  Unlink,
  Loader2,
  CheckCircle2
} from 'lucide-react';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { toast } from 'sonner';

interface OAuth2ClientCardProps {
  client: {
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
  onViewDetails: (client: any) => void;
  onEdit: (client: any) => void;
  onDelete: (id: number) => void;
}

export default function OAuth2ClientCard({ 
  client, 
  onViewDetails, 
  onEdit, 
  onDelete 
}: OAuth2ClientCardProps) {
  const [isHovered, setIsHovered] = useState(false);
  const [isConnecting, setIsConnecting] = useState(false);
  const [isDisconnecting, setIsDisconnecting] = useState(false);

  const isConnected = !!client.access_token;

  function getStatusColor(status: string, hasToken: boolean) {
    if (hasToken && status === 'active') {
      return 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-300';
    }
    switch (status) {
      case 'active': return 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-300';
      case 'revoked': return 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-300';
      case 'expired': return 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-300';
      default: return 'bg-gray-100 text-gray-800 dark:bg-gray-900 dark:text-gray-300';
    }
  }

  function getStatusLabel(status: string, hasToken: boolean) {
    if (hasToken && status === 'active') return 'Connected';
    if (!hasToken) return 'Not Connected';
    return status;
  }

  async function handleConnect(e: React.MouseEvent) {
    e.stopPropagation();
    setIsConnecting(true);

    try {
      // Get the auth URL from the server
      const response = await fetch(`/oauth2/${client.id}/auth-url`, {
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'same-origin',
      });

      if (!response.ok) {
        throw new Error('Failed to get authorization URL');
      }

      const data = await response.json();

      console.log(data);
      
      // Open popup window
      const width = 600;
      const height = 700;
      const left = window.screenX + (window.outerWidth - width) / 2;
      const top = window.screenY + (window.outerHeight - height) / 2;
      
      const popup = window.open(
        data.auth_url,
        'oauth_popup',
        `width=${width},height=${height},left=${left},top=${top},scrollbars=yes,resizable=yes`
      );

      if (!popup) {
        toast.error('Popup blocked. Please allow popups for this site.');
        setIsConnecting(false);
        return;
      }

      // Listen for message from popup
      const handleMessage = (event: MessageEvent) => {
        if (event.origin !== window.location.origin) return;
        if (event.data?.type !== 'oauth_callback') return;

        window.removeEventListener('message', handleMessage);
        setIsConnecting(false);

        if (event.data.status === 'success') {
          toast.success(event.data.message || 'Connected successfully!');
          router.reload();
        } else {
          toast.error(event.data.message || 'Connection failed');
        }
      };

      window.addEventListener('message', handleMessage);

      // Also check if popup is closed manually
      const checkClosed = setInterval(() => {
        if (popup.closed) {
          clearInterval(checkClosed);
          window.removeEventListener('message', handleMessage);
          setIsConnecting(false);
        }
      }, 500);

    } catch (error) {
      console.error('Connect error:', error);
      toast.error('Failed to start connection');
      setIsConnecting(false);
    }
  }

  function handleDisconnect(e: React.MouseEvent) {
    e.stopPropagation();
    
    if (!confirm('Disconnect this OAuth2 client? This will revoke the access token.')) {
      return;
    }

    setIsDisconnecting(true);
    router.post(`/oauth2/${client.id}/disconnect`, {}, {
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
        setIsDisconnecting(false);
      }
    });
  }

  return (
    <div
      className="group relative flex items-center justify-between p-4 border rounded-lg bg-card hover:bg-muted/50 transition-colors cursor-pointer"
      onMouseEnter={() => setIsHovered(true)}
      onMouseLeave={() => setIsHovered(false)}
      onClick={() => onViewDetails(client)}
    >
      <div className="flex items-center gap-3 flex-1 min-w-0">
        <div className="flex-shrink-0">
          <div className={`h-10 w-10 rounded-lg flex items-center justify-center ${
            isConnected 
              ? 'bg-green-100 dark:bg-green-900/30' 
              : 'bg-primary/10'
          }`}>
            {isConnected ? (
              <CheckCircle2 className="h-5 w-5 text-green-600 dark:text-green-400" />
            ) : (
              <Key className="h-5 w-5 text-primary" />
            )}
          </div>
        </div>
        
        <div className="flex-1 min-w-0">
          <div className="flex items-center gap-2 mb-1">
            <h3 className="font-medium text-sm truncate">{client.service}</h3>
            <Badge variant="outline" className="text-xs flex-shrink-0 hidden sm:inline-flex">
              {client.service_slug}
            </Badge>
            <span className={`px-2 py-1 rounded-full text-xs font-medium ${getStatusColor(client.status, isConnected)}`}>
              {getStatusLabel(client.status, isConnected)}
            </span>
          </div>
          <div className="text-xs text-muted-foreground space-y-0.5">
            <p className="truncate">Client ID: {client.client_id}</p>
            {client.expires_at && isConnected && (
              <p className="truncate">
                Expires: {new Date(client.expires_at).toLocaleString('vi-VN')}
              </p>
            )}
          </div>
        </div>
      </div>
      
      {/* Desktop Actions */}
      <div className={`hidden sm:flex items-center gap-2 transition-opacity duration-200 ${isHovered ? 'opacity-100' : 'opacity-0'}`}>
        {isConnected ? (
          <Button
            size="sm"
            variant="outline"
            className="h-8 text-xs text-red-600 hover:text-red-700 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-900/20"
            onClick={handleDisconnect}
            disabled={isDisconnecting}
          >
            {isDisconnecting ? (
              <Loader2 className="h-3 w-3 mr-1 animate-spin" />
            ) : (
              <Unlink className="h-3 w-3 mr-1" />
            )}
            Disconnect
          </Button>
        ) : (
          <Button
            size="sm"
            variant="default"
            className="h-8 text-xs"
            onClick={handleConnect}
            disabled={isConnecting}
          >
            {isConnecting ? (
              <Loader2 className="h-3 w-3 mr-1 animate-spin" />
            ) : (
              <Link className="h-3 w-3 mr-1" />
            )}
            Connect
          </Button>
        )}
        
        <Button
          size="sm"
          variant="destructive"
          className="h-8 w-8 p-0"
          onClick={(e) => {
            e.stopPropagation();
            onDelete(client.id);
          }}
        >
          <Trash2 className="h-3 w-3" />
        </Button>
      </div>

      {/* Mobile Actions */}
      <div className="flex sm:hidden">
        <DropdownMenu>
          <DropdownMenuTrigger asChild>
            <Button
              variant="ghost"
              size="sm"
              className="h-8 w-8 p-0 hover:bg-muted"
              onClick={(e) => e.stopPropagation()}
            >
              <MoreHorizontal className="h-4 w-4" />
              <span className="sr-only">More actions</span>
            </Button>
          </DropdownMenuTrigger>
          <DropdownMenuContent align="end" className="w-48">
            {isConnected ? (
              <DropdownMenuItem 
                onClick={(e) => {
                  e.stopPropagation();
                  handleDisconnect(e as any);
                }}
                className="text-red-600 focus:text-red-600"
              >
                <Unlink className="h-3 w-3 mr-2" />
                Disconnect
              </DropdownMenuItem>
            ) : (
              <DropdownMenuItem onClick={(e) => {
                e.stopPropagation();
                handleConnect(e as any);
              }}>
                <Link className="h-3 w-3 mr-2" />
                Connect
              </DropdownMenuItem>
            )}
            <DropdownMenuItem 
              onClick={() => onDelete(client.id)}
              className="text-destructive focus:text-destructive"
            >
              <Trash2 className="h-3 w-3 mr-2" />
              Delete Client
            </DropdownMenuItem>
          </DropdownMenuContent>
        </DropdownMenu>
      </div>
    </div>
  );
}
