import { Button } from '@/components/ui/button';
import { type Employee } from './types';

export default function EmployeeItem({
  index,
  emp,
  onView,
}: {
  index: number;
  emp: Employee;
  onView: (emp: Employee) => void;
}) {
  return (
    <tr className="hover:bg-accent/30">
      <td className="px-4 py-3 text-sm">{index}</td>
      <td className="px-4 py-3 text-sm font-medium">{emp.email}</td>
      <td className="px-4 py-3 text-sm">{emp.position}</td>
      <td className="px-4 py-3 text-sm">{emp.department}</td>
      <td className="px-4 py-3 text-sm">
        <Button size="sm" variant="outline" onClick={() => onView(emp)}>
          Xem chi tiết
        </Button>
      </td>
    </tr>
  );
}
