import React from 'react';
import { usePage } from '@inertiajs/react';
import NotificationBell from './notification-bell';
import UserMenu from './user-menu';

export default function HeaderActions() {
  const { props } = usePage();
  const user = (props as any).auth?.user;

  if (!user) {
    return null;
  }

  return (
    <div className="flex items-center gap-2">
      {/* Notification Bell */}
      <NotificationBell />
      
      {/* User Menu */}
      <UserMenu user={user} />
    </div>
  );
}
