import React, { useState, useEffect, useRef } from 'react';
import { router, usePage } from '@inertiajs/react';
import { Bell, X } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import {
  Sheet,
  SheetContent,
  SheetDescription,
  SheetHeader,
  SheetTitle,
  SheetTrigger,
} from '@/components/ui/sheet';
import { api } from '@/libs/api';

type Notification = {
  id: string;
  title: string;
  message: string;
  type: 'success' | 'error' | 'info' | 'warning';
  read_at: string | null;
  created_at: string;
};

interface NotificationSidebarProps {
  children: React.ReactNode;
  notifications?: Notification[];
  unreadCount?: number;
  setNotifications?: React.Dispatch<React.SetStateAction<Notification[]>>;
  setUnreadCount?: React.Dispatch<React.SetStateAction<number>>;
}

export default function NotificationSidebar({ 
  children, 
  notifications: propNotifications,
  unreadCount: propUnreadCount,
  setNotifications: propSetNotifications,
  setUnreadCount: propSetUnreadCount
}: NotificationSidebarProps) {
  const { props } = usePage();
  const sharedNotifications = (props as any).notifications || [];
  const sharedUnreadCount = (props as any).unreadNotificationCount || 0;
  
  const [isOpen, setIsOpen] = useState(false);
  const [notifications, setNotifications] = useState<Notification[]>(
    propNotifications || sharedNotifications
  );
  const [unreadCount, setUnreadCount] = useState(
    propUnreadCount || sharedUnreadCount
  );
  const [loading, setLoading] = useState(false);
  const [hasMore, setHasMore] = useState(true);
  const [page, setPage] = useState(1);
  const scrollRef = useRef<HTMLDivElement>(null);

  // Use prop setters if available, otherwise use local state
  const actualSetNotifications = propSetNotifications || setNotifications;
  const actualSetUnreadCount = propSetUnreadCount || setUnreadCount;

  // Update state when props change (from notification-bell real-time updates)
  useEffect(() => {
    if (propNotifications) {
      setNotifications(propNotifications);
    }
  }, [propNotifications]);

  useEffect(() => {
    if (propUnreadCount !== undefined) {
      setUnreadCount(propUnreadCount);
    }
  }, [propUnreadCount]);

  // Update state when shared data changes (page load/navigation)
  useEffect(() => {
    if (!propNotifications) {
      setNotifications(sharedNotifications);
    }
    if (propUnreadCount === undefined) {
      setUnreadCount(sharedUnreadCount);
    }
  }, [sharedNotifications, sharedUnreadCount]);

  // Load more notifications when scrolling
  useEffect(() => {
    const scrollElement = scrollRef.current;
    if (!scrollElement || !isOpen) return;

    function handleScroll() {
      const scrollElement = scrollRef.current;
      if (!scrollElement) return;
      
      const { scrollTop, scrollHeight, clientHeight } = scrollElement;
      if (scrollHeight - scrollTop <= clientHeight + 50 && hasMore && !loading) {
        loadMoreNotifications();
      }
    }

    scrollElement.addEventListener('scroll', handleScroll);
    return () => scrollElement.removeEventListener('scroll', handleScroll);
  }, [isOpen, hasMore, loading]);

  function loadMoreNotifications() {
    if (loading || !hasMore) return;

    setLoading(true);
    router.get('/notifications', { page: page + 1 }, {
      preserveState: true,
      preserveScroll: true,
      onSuccess: (page) => {
        const newNotifications = page.props.notifications as Notification[];
        actualSetNotifications((prev: Notification[]) => [...prev, ...newNotifications]);
        setPage(prev => prev + 1);
        setHasMore(newNotifications.length === 5); // Assuming 5 per page
        setLoading(false);
      },
      onError: () => {
        setLoading(false);
      }
    });
  }

  async function markAsRead(notificationId: string) {
    try {
      const response = await api.post(`/notifications/${notificationId}/read`);

      if (response.ok) {
        actualSetNotifications((prev: Notification[]) => 
          prev.map(notif => 
            notif.id === notificationId 
              ? { ...notif, read_at: new Date().toISOString() }
              : notif
          )
        );
        actualSetUnreadCount((prev: number) => Math.max(0, prev - 1));
      }
    } catch (error) {
      console.error('Error marking notification as read:', error);
    }
  }

  async function markAllAsRead() {
    const unreadNotifications = notifications.filter(n => !n.read_at);
    if (unreadNotifications.length === 0) return;

    try {
      const response = await api.post('/notifications/mark-all-read');
      
      if (response.ok) {
        actualSetNotifications((prev: Notification[]) => 
          prev.map(notif => ({ ...notif, read_at: new Date().toISOString() }))
        );
        actualSetUnreadCount(0);
      }
    } catch (error) {
      console.error('Error marking all notifications as read:', error);
    }
  }

  function getNotificationIcon(type: string) {
    switch (type) {
      case 'success':
        return '';
      case 'error':
        return '';
      case 'warning':
        return '';
      default:
        return '';
    }
  }

  function formatTimeAgo(dateString: string) {
    const date = new Date(dateString);
    const now = new Date();
    const diffInSeconds = Math.floor((now.getTime() - date.getTime()) / 1000);
    
    if (diffInSeconds < 60) return 'Vừa xong';
    if (diffInSeconds < 3600) return `${Math.floor(diffInSeconds / 60)} phút trước`;
    if (diffInSeconds < 86400) return `${Math.floor(diffInSeconds / 3600)} giờ trước`;
    return `${Math.floor(diffInSeconds / 86400)} ngày trước`;
  }

  return (
    <Sheet open={isOpen} onOpenChange={setIsOpen}>
      <SheetTrigger asChild>
        {children}
      </SheetTrigger>
      <SheetContent 
        side="right" 
        className="w-full sm:w-[400px] md:w-[500px] lg:w-[600px] p-0 h-full"
      >
        <div className="flex flex-col h-full">
          {/* Header */}
          <SheetHeader>
            <SheetTitle className="flex items-center gap-2">
              <span>Thông báo</span>
              {unreadCount > 0 && (
                  <Badge variant="destructive" className="text-xs">
                    {unreadCount > 99 ? '99+' : unreadCount}
                  </Badge>
                )}
            </SheetTitle>
            <SheetDescription>
              {unreadCount > 0 && (
                <button
                  onClick={markAllAsRead}
                  className="text-xs text-muted-foreground hover:text-foreground transition-colors cursor-pointer underline"
                >
                  Đọc tất cả
                </button>
              )}
            </SheetDescription>
          </SheetHeader>

          {/* Content */}
          <div className="flex-1 overflow-hidden">
            <div 
              ref={scrollRef}
              className="h-full overflow-y-auto p-6"
            >
              {notifications.length === 0 ? (
                <div className="flex flex-col items-center justify-center h-full text-center">
                  <Bell className="h-16 w-16 text-muted-foreground/50 mb-4" />
                  <h3 className="text-lg font-medium mb-2">Chưa có thông báo nào</h3>
                  <p className="text-muted-foreground">
                    Bạn sẽ nhận được thông báo khi có hoạt động mới
                  </p>
                </div>
              ) : (
                <div className="space-y-4">
                  {notifications.map((notification) => (
                    <div
                      key={notification.id}
                      className={`p-4 rounded-lg border transition-colors hover:bg-muted/50 ${
                        !notification.read_at ? 'bg-blue-50/50 border-blue-200' : 'bg-background'
                      }`}
                    >
                      <div className="flex items-start gap-3">
                        <span className="text-xl flex-shrink-0 mt-0.5">
                          {getNotificationIcon(notification.type)}
                        </span>
                        <div className="flex-1 min-w-0">
                          <div className="flex items-start justify-between mb-2">
                            <h4 className={`font-medium text-sm ${
                              notification.type === 'error' ? 'text-red-600' :
                              notification.type === 'success' ? 'text-green-600' :
                              notification.type === 'warning' ? 'text-yellow-600' :
                              'text-blue-600'
                            }`}>
                              {notification.title}
                            </h4>
                            {!notification.read_at && (
                              <div className="w-2 h-2 bg-blue-500 rounded-full flex-shrink-0 mt-2" />
                            )}
                          </div>
                          <p className="text-sm text-muted-foreground mb-3 leading-relaxed">
                            {notification.message}
                          </p>
                          <div className="flex items-center justify-between">
                            <p className="text-xs text-muted-foreground">
                              {formatTimeAgo(notification.created_at)}
                            </p>
                            {!notification.read_at && (
                              <Button
                                size="sm"
                                variant="outline"
                                onClick={() => markAsRead(notification.id)}
                                className="h-7 px-3 text-xs"
                              >
                                Đánh dấu đã đọc
                              </Button>
                            )}
                          </div>
                        </div>
                      </div>
                    </div>
                  ))}
                  
                  {loading && (
                    <div className="flex items-center justify-center py-8">
                      <div className="animate-spin rounded-full h-6 w-6 border-b-2 border-primary"></div>
                      <p className="text-sm text-muted-foreground ml-2">Đang tải...</p>
                    </div>
                  )}
                  
                  {!hasMore && notifications.length > 0 && (
                    <div className="text-center py-4 text-sm text-muted-foreground">
                      Đã hiển thị tất cả thông báo
                    </div>
                  )}
                </div>
              )}
            </div>
          </div>
        </div>
      </SheetContent>
    </Sheet>
  );
}
