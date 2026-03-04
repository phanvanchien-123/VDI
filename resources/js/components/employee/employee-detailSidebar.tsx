import React from 'react';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import {
  Sheet,
  SheetContent,
  SheetHeader,
  SheetTitle,
  SheetDescription,
  SheetFooter,
} from '@/components/ui/sheet';
import { type Employee } from './types';

interface Props {
  isOpen: boolean;
  onClose: () => void;
  employee: Employee | null;
}

export default function EmployeeDetailSidebar({ isOpen, onClose, employee }: Props) {
  if (!employee) return null;

  return (
    <Sheet open={isOpen} onOpenChange={onClose}>
      <SheetContent
        side="right"
        className="w-full sm:w-[400px] md:w-[500px] lg:w-[600px] h-full overflow-y-auto"
      >
        <SheetHeader>
          <SheetTitle>Chi tiết nhân viên</SheetTitle>
          <SheetDescription>Xem thông tin đầy đủ của {employee.name}</SheetDescription>
        </SheetHeader>

        <div className="py-6 px-4 space-y-6">
          <InfoRow label="Mã nhân viên" value={employee.employeeCode ?? '-'} />
          <InfoRow label="Họ tên" value={employee.name} />
          <InfoRow label="Chức vụ" value={employee.position} />
          <InfoRow label="Phòng ban" value={employee.department} />
          <InfoRow label="Email" value={employee.email ?? '-'} />
          <InfoRow label="Quản lý" value={employee.manager ?? '-'} />
          <InfoRow label="Địa chỉ" value={employee.location_name ?? '-'} />
        </div>
      </SheetContent>
    </Sheet>
  );
}

function InfoRow({ label, value }: { label: string; value: string }) {
  return (
    <div className="flex flex-col gap-1">
      <Label className="text-sm text-muted-foreground">{label}</Label>
      <div className="text-sm font-medium text-foreground break-words">{value}</div>
    </div>
  );
}
