// types.ts
export interface Employee {
  id: number;
  name: string;
  position: string;
  department: string;
  email?: string;
  phone?: string;
  employeeCode?: string;
  status?: string;
  address?: string;
  dateOfJoining?: string;
  manager?: string;
  location_name?:string;
}

// Toolbar props
export interface ToolbarProps {
  search: string;
  setSearch: (v: string) => void;
  onSearch: () => void;
}

// Content props
export interface ContentProps {
  employees: Employee[];
  currentPage: number;
  perPage: number;
}
