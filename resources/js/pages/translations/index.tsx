import React, { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Badge } from '@/components/ui/badge';
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '@/components/ui/table';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Plus, Search, Filter } from 'lucide-react';

interface Language {
  id: number;
  code: string;
  name: string;
  native_name: string;
  is_active: boolean;
}

interface TranslationProject {
  id: number;
  name: string;
  description: string;
  source_language: Language;
  target_language_ids: number[];
  status: 'active' | 'completed' | 'paused';
  deadline: string | null;
  created_at: string;
  completion_percentage: number;
  total_keys: number;
  translated_keys: number;
}

interface Props {
  projects: {
    data: TranslationProject[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
  };
  languages: Language[];
  filters: {
    search?: string;
    status?: string;
    source_language?: string;
  };
}

const statusColors = {
  active: 'bg-green-100 text-green-800',
  completed: 'bg-blue-100 text-blue-800',
  paused: 'bg-yellow-100 text-yellow-800',
};

export default function TranslationProjects({ projects, languages, filters }: Props) {
  const [search, setSearch] = useState(filters.search || '');
  const [status, setStatus] = useState(filters.status || '');
  const [sourceLanguage, setSourceLanguage] = useState(filters.source_language || '');

  const handleFilter = () => {
    router.get('/translation-projects', {
      search: search || undefined,
      status: status || undefined,
      source_language: sourceLanguage || undefined,
    }, {
      preserveState: true,
      preserveScroll: true,
    });
  };

  const clearFilters = () => {
    setSearch('');
    setStatus('');
    setSourceLanguage('');
    router.get('/translation-projects');
  };

  return (
    <AppLayout>
      <Head title="Translation Projects" />
      
      <div className="space-y-6">
        <div className="flex items-center justify-between">
          <div>
            <h1 className="text-3xl font-bold tracking-tight">Translation Projects</h1>
            <p className="text-muted-foreground">
              Manage your translation projects and track progress
            </p>
          </div>
          <Link href="/translation-projects/create">
            <Button>
              <Plus className="mr-2 h-4 w-4" />
              New Project
            </Button>
          </Link>
        </div>

        {/* Filters */}
        <Card>
          <CardHeader>
            <CardTitle className="flex items-center gap-2">
              <Filter className="h-4 w-4" />
              Filters
            </CardTitle>
          </CardHeader>
          <CardContent>
            <div className="flex flex-col sm:flex-row gap-4">
              <div className="flex-1">
                <div className="relative">
                  <Search className="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400 h-4 w-4" />
                  <Input
                    placeholder="Search projects..."
                    value={search}
                    onChange={(e) => setSearch(e.target.value)}
                    className="pl-10"
                  />
                </div>
              </div>
              <Select value={status} onValueChange={setStatus}>
                <SelectTrigger className="w-full sm:w-[180px]">
                  <SelectValue placeholder="All Statuses" />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="all">All Statuses</SelectItem>
                  <SelectItem value="active">Active</SelectItem>
                  <SelectItem value="completed">Completed</SelectItem>
                  <SelectItem value="paused">Paused</SelectItem>
                </SelectContent>
              </Select>
              <Select value={sourceLanguage} onValueChange={setSourceLanguage}>
                <SelectTrigger className="w-full sm:w-[180px]">
                  <SelectValue placeholder="Source Language" />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="all_languages">All Languages</SelectItem>
                  {languages?.map((lang) => (
                    <SelectItem key={lang.id} value={lang.id.toString()}>
                      {lang.name}
                    </SelectItem>
                  )) || []}
                </SelectContent>
              </Select>
              <div className="flex gap-2">
                <Button onClick={handleFilter}>Apply</Button>
                <Button variant="outline" onClick={clearFilters}>Clear</Button>
              </div>
            </div>
          </CardContent>
        </Card>

        {/* Projects Table */}
        <Card>
          <CardContent className="p-0">
            <Table>
              <TableHeader>
                <TableRow>
                  <TableHead>Project</TableHead>
                  <TableHead>Source Language</TableHead>
                  <TableHead>Status</TableHead>
                  <TableHead>Progress</TableHead>
                  <TableHead>Deadline</TableHead>
                  <TableHead>Created</TableHead>
                  <TableHead className="text-right">Actions</TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                {!projects?.data || projects.data.length === 0 ? (
                  <TableRow>
                    <TableCell colSpan={7} className="text-center py-8">
                      <div className="text-muted-foreground">
                        No translation projects found.
                        <Link href="/translation-projects/create" className="text-primary hover:underline ml-1">
                          Create your first project
                        </Link>
                      </div>
                    </TableCell>
                  </TableRow>
                ) : (
                  projects?.data?.map((project) => (
                    <TableRow key={project.id}>
                      <TableCell>
                        <div>
                          <Link 
                            href={`/translation-projects/${project.id}`}
                            className="font-medium hover:underline"
                          >
                            {project.name}
                          </Link>
                          <p className="text-sm text-muted-foreground mt-1">
                            {project.description}
                          </p>
                        </div>
                      </TableCell>
                      <TableCell>
                        <Badge variant="outline">
                          {project.source_language.name}
                        </Badge>
                      </TableCell>
                      <TableCell>
                        <Badge className={statusColors[project.status]}>
                          {project.status.charAt(0).toUpperCase() + project.status.slice(1)}
                        </Badge>
                      </TableCell>
                      <TableCell>
                        <div className="flex items-center gap-2">
                          <div className="w-full bg-gray-200 rounded-full h-2">
                            <div 
                              className="bg-primary h-2 rounded-full" 
                              style={{ width: `${project.completion_percentage}%` }}
                            />
                          </div>
                          <span className="text-sm text-muted-foreground min-w-[3rem]">
                            {project.completion_percentage}%
                          </span>
                        </div>
                        <p className="text-xs text-muted-foreground mt-1">
                          {project.translated_keys} / {project.total_keys} keys
                        </p>
                      </TableCell>
                      <TableCell>
                        {project.deadline ? (
                          <span className="text-sm">
                            {new Date(project.deadline).toLocaleDateString()}
                          </span>
                        ) : (
                          <span className="text-muted-foreground">No deadline</span>
                        )}
                      </TableCell>
                      <TableCell>
                        <span className="text-sm text-muted-foreground">
                          {new Date(project.created_at).toLocaleDateString()}
                        </span>
                      </TableCell>
                      <TableCell className="text-right">
                        <Link href={`/translation-projects/${project.id}`}>
                          <Button variant="outline" size="sm">
                            View
                          </Button>
                        </Link>
                      </TableCell>
                    </TableRow>
                  ))
                )}
              </TableBody>
            </Table>
          </CardContent>
        </Card>

        {/* Pagination */}
        {projects?.last_page > 1 && (
          <div className="flex items-center justify-between">
            <p className="text-sm text-muted-foreground">
              Showing {((projects.current_page - 1) * projects.per_page) + 1} to{' '}
              {Math.min(projects.current_page * projects.per_page, projects.total)} of{' '}
              {projects.total} results
            </p>
            <div className="flex gap-2">
              {projects.current_page > 1 && (
                <Button 
                  variant="outline" 
                  onClick={() => router.get(`/translation-projects?page=${projects.current_page - 1}`)}
                >
                  Previous
                </Button>
              )}
              {projects.current_page < projects.last_page && (
                <Button 
                  variant="outline"
                  onClick={() => router.get(`/translation-projects?page=${projects.current_page + 1}`)}
                >
                  Next
                </Button>
              )}
            </div>
          </div>
        )}
      </div>
    </AppLayout>
  );
}