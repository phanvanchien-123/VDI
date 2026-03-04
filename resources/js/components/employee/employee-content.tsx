import { useState } from 'react';
import EmployeeItem from './employee-item';
import EmployeeEmptyState from './employee-empty-state';
import EmployeeDetailSidebar from './employee-detailSidebar';
import { type Employee, type ContentProps } from './types';

export default function EmployeeContent({ employees, currentPage, perPage }: ContentProps) {
  const [selectedEmployee, setSelectedEmployee] = useState<Employee | null>(null);
  const [sidebarOpen, setSidebarOpen] = useState(false);

  function handleView(emp: Employee) {
    setSelectedEmployee(emp);
    setSidebarOpen(true);
  }

  function handleClose() {
    setSidebarOpen(false);
    setTimeout(() => setSelectedEmployee(null), 200);
  }

  return (
    <>
      <div className="overflow-hidden rounded-lg border border-border bg-card shadow-sm">
        <table className="min-w-full divide-y divide-border">
          <thead className="bg-muted">
            <tr>
              <th className="px-4 py-3 text-left text-sm font-semibold text-muted-foreground">#</th>
              <th className="px-4 py-3 text-left text-sm font-semibold text-muted-foreground">Email</th>
              <th className="px-4 py-3 text-left text-sm font-semibold text-muted-foreground">Chức vụ</th>
              <th className="px-4 py-3 text-left text-sm font-semibold text-muted-foreground">Phòng ban</th>
              <th className="px-4 py-3 text-left text-sm font-semibold text-muted-foreground">Thao tác</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-border">
            {employees.map((emp, i) => (
              <EmployeeItem
                key={emp.id}
                index={(currentPage - 1) * perPage + (i + 1)}
                emp={emp}
                onView={handleView}
              />
            ))}
            {employees.length === 0 && <EmployeeEmptyState />}
          </tbody>
        </table>
      </div>

      {/* Sidebar chi tiết */}
      <EmployeeDetailSidebar
        isOpen={sidebarOpen}
        onClose={handleClose}
        employee={selectedEmployee}
      />
    </>
  );
}
