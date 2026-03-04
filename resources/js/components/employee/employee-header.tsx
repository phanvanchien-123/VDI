export default function EmployeeHeader({ title }: { title: string }) {
	return <div className="flex items-center"><h1 className="text-xl font-bold text-foreground">{title}</h1></div>;
}