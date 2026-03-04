import { useEffect, useMemo, useRef, useState } from 'react'; import { router } from '@inertiajs/react'; import { Input } from '@/components/ui/input'; import { Button } from '@/components/ui/button'; import { Card } from '@/components/ui/card'; import { Search } from 'lucide-react';
import { type ToolbarProps } from './types';
export default function EmployeeToolbar({ search, setSearch, onSearch }: ToolbarProps) {
	const [suggestions, setSuggestions] = useState<Array<{ id: number; code?: string; full_name: string; subtitle?: string }>>([]);
	const [open, setOpen] = useState(false);
	const [activeIndex, setActiveIndex] = useState(0);
	const abortRef = useRef<AbortController | null>(null);

	const fetchSuggestions = useMemo(() => {
		let timeout: any;
		return (value: string) => {
			clearTimeout(timeout);
			if (abortRef.current) abortRef.current.abort();
			if (!value) { setSuggestions([]); setOpen(false); return; }
			timeout = setTimeout(async () => {
				try {
					const controller = new AbortController();
					abortRef.current = controller;
					const resp = await fetch(`/employee/search?q=${encodeURIComponent(value)}`, { signal: controller.signal });
					const data = await resp.json();
					setSuggestions(data.data || []);
					setOpen((data.data || []).length > 0);
					setActiveIndex(0);
				} catch (e) {
					// ignore abort
				}
			}, 200);
		};
	}, []);

	useEffect(() => { fetchSuggestions(search); }, [search, fetchSuggestions]);

	const handleKeyDown = (e: React.KeyboardEvent<HTMLInputElement>) => {
		if (!open || suggestions.length === 0) { if (e.key === 'Enter') onSearch(); return; }
		if (e.key === 'ArrowDown') { e.preventDefault(); setActiveIndex(i => Math.min(i + 1, suggestions.length - 1)); }
		if (e.key === 'ArrowUp') { e.preventDefault(); setActiveIndex(i => Math.max(i - 1, 0)); }
		if (e.key === 'Enter') { e.preventDefault(); const item = suggestions[activeIndex]; if (item) { if (item.code) { const url = new URL(window.location.href); url.searchParams.set('search', item.code); router.get(url.toString(), {}, { preserveState: true, preserveScroll: true }); } else { setSearch(item.full_name); onSearch(); } setOpen(false); } }
		if (e.key === 'Escape') { setOpen(false); }
	};

	return (
		<div className="relative">
			<div className="flex items-center gap-2">
				<Input placeholder="Tìm kiếm theo mã hoặc tên..." value={search} onChange={(e)=>setSearch(e.target.value)} className="w-72" onKeyDown={handleKeyDown} onFocus={()=>{ if(suggestions.length>0) setOpen(true); }} />
				<Button onClick={onSearch}><Search className="w-4 h-4 mr-1" />Tìm kiếm</Button>
			</div>
			{open && suggestions.length > 0 && (
				<Card className="absolute z-50 mt-2 w-[24rem] max-h-72 overflow-auto p-1">
					<ul>
						{suggestions.map((s, idx) => (
						<li key={s.id} className={`px-3 py-2 rounded cursor-pointer ${idx===activeIndex ? 'bg-accent' : ''}`} onMouseEnter={()=>setActiveIndex(idx)} onMouseDown={(e)=>{ e.preventDefault(); if (s.code) { const url = new URL(window.location.href); url.searchParams.set('search', s.code); router.get(url.toString(), {}, { preserveState: true, preserveScroll: true }); } else { setSearch(s.full_name); onSearch(); } setOpen(false); }}>
								<div className="text-sm font-medium text-foreground">{s.code ? `[${s.code}] ` : ''}{s.full_name}</div>
								{s.subtitle && <div className="text-xs text-muted-foreground">{s.subtitle}</div>}
							</li>
						))}
					</ul>
				</Card>
			)}
		</div>
	);
}