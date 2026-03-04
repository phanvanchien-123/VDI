import React, { useEffect, useState } from 'react';
import { Bell } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { usePage } from '@inertiajs/react';
import { toast } from 'sonner';
import NotificationSidebar from './notification-sidebar';
import { Check, X, AlertTriangle, Info } from 'lucide-react';

declare global {
    interface Window {
        // eslint-disable-next-line @typescript-eslint/no-explicit-any
        Echo: any;
    }
}

type Notification = {
  id: string;
  title: string;
  message: string;
  type: 'success' | 'error' | 'info' | 'warning';
  read_at: string | null;
  created_at: string;
};

export default function NotificationBell() {
  const { props } = usePage();
  const sharedNotifications = (props as any).notifications || [];
  const sharedUnreadCount = (props as any).unreadNotificationCount || 0;
  const user = (props.auth as any).user;
  
  const [notifications, setNotifications] = useState<Notification[]>(sharedNotifications);
  const [unreadCount, setUnreadCount] = useState(sharedUnreadCount);

  // Update state when shared data changes
  useEffect(() => {
    setNotifications(sharedNotifications);
    setUnreadCount(sharedUnreadCount);
  }, [sharedNotifications, sharedUnreadCount]);

  useEffect(() => {
    if (!user?.id || !window.Echo) {
      console.log('No user or Echo not available');
      return;
    }
  
    const channelName = `App.Models.User.${user.id}`;
    console.log('Subscribing to channel:', channelName);
  
    const channel = window.Echo.private(channelName);
  
    const handler = (notification: any) => {
      console.log('Notification received:', notification);
      
      // Hiển thị toast notification
      const notificationData = notification.notification || notification;
      const title = notificationData.title || 'Thông báo';
      const message = notificationData.message || 'Bạn có thông báo mới';
      const type = notificationData.type || 'info';
      const id = notificationData.id || `socket_${Date.now()}_${Math.random().toString(36).substr(2, 9)}`;
      
      // Tạo notification object mới để thêm vào sidebar
      const newNotification: Notification = {
        id: id,
        title: title,
        message: message,
        type: type as 'success' | 'error' | 'info' | 'warning',
        read_at: null,
        created_at: notificationData.created_at || new Date().toISOString()
      };
      
      // Thêm notification mới vào đầu danh sách
      setNotifications((prev: Notification[]) => [newNotification, ...prev]);
      setUnreadCount((prev: number) => prev + 1);
      
      // Chọn màu sắc dựa trên type
      let toastType: 'success' | 'error' | 'warning' | 'info' = 'info';
      
      switch (type) {
        case 'success':
          toastType = 'success';
          break;
        case 'error':
          toastType = 'error';
          break;
        case 'warning':
          toastType = 'warning';
          break;
        default:
          toastType = 'info';
      }
      
      // Hiển thị toast
      toast[toastType](title, {
        description: message,
        duration: 5000,
        action: notificationData.action_url ? {
          label: 'Xem chi tiết',
          onClick: () => {
            // Có thể navigate đến action_url nếu cần
            console.log('Navigate to:', notificationData.action_url);
          }
        } : undefined
      });
    };
  
    channel.notification(handler);
  
    return () => {
      console.log('Cleaning up notification listener');
      try {
        window.Echo.leave(channelName);
      } catch (error) {
        console.log('Error leaving channel:', error);
      }
    };
  }, [user?.id]);

  return (
    <NotificationSidebar 
      notifications={notifications}
      unreadCount={unreadCount}
      setNotifications={setNotifications}
      setUnreadCount={setUnreadCount}
    >
      <Button variant="ghost" size="icon" className="h-9 w-9 relative">
        <Bell className="h-4 w-4" />
        {unreadCount > 0 && (
          <Badge 
            variant="destructive" 
            className="absolute -top-1 -right-1 h-5 w-5 flex items-center justify-center p-0 text-xs"
          >
            {unreadCount > 99 ? '99+' : unreadCount}
          </Badge>
        )}
        <span className="sr-only">Notifications</span>
      </Button>
    </NotificationSidebar>
  );
}
