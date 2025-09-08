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
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
  DialogTrigger,
} from '@/components/ui/dialog';
import {
  AlertDialog,
  AlertDialogAction,
  AlertDialogCancel,
  AlertDialogContent,
  AlertDialogDescription,
  AlertDialogFooter,
  AlertDialogHeader,
  AlertDialogTitle,
  AlertDialogTrigger,
} from '@/components/ui/alert-dialog';
import { Label } from '@/components/ui/label';
import { Checkbox } from '@/components/ui/checkbox';
import {
  Plus,
  Edit,
  Trash2,
  Search,
  Filter,
  Globe,
  CheckCircle,
  XCircle,
} from 'lucide-react';

interface Language {
  id: number;
  code: string;
  name: string;
  native_name: string;
  is_active: boolean;
  created_at: string;
  updated_at: string;
  projects_count?: number;
}

interface Props {
  languages: {
    data: Language[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
  };
  filters: {
    search?: string;
    status?: string;
  };
}

export default function LanguagesIndex({ languages, filters }: Props) {
  const [search, setSearch] = useState(filters.search || '');
  const [status, setStatus] = useState(filters.status || '');
  const [isCreateDialogOpen, setIsCreateDialogOpen] = useState(false);
  const [editingLanguage, setEditingLanguage] = useState<Language | null>(null);
  const [formData, setFormData] = useState({
    code: '',
    name: '',
    native_name: '',
    is_active: true,
  });
  const [formErrors, setFormErrors] = useState<Record<string, string>>({});
  const [isSubmitting, setIsSubmitting] = useState(false);

  const handleFilter = () => {
    router.get('/languages', {
      search: search || undefined,
      status: status || undefined,
    }, {
      preserveState: true,
      preserveScroll: true,
    });
  };

  const clearFilters = () => {
    setSearch('');
    setStatus('');
    router.get('/languages');
  };

  const resetForm = () => {
    setFormData({
      code: '',
      name: '',
      native_name: '',
      is_active: true,
    });
    setFormErrors({});
    setEditingLanguage(null);
  };

  const openCreateDialog = () => {
    resetForm();
    setIsCreateDialogOpen(true);
  };

  const openEditDialog = (language: Language) => {
    setFormData({
      code: language.code,
      name: language.name,
      native_name: language.native_name,
      is_active: language.is_active,
    });
    setEditingLanguage(language);
    setFormErrors({});
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setIsSubmitting(true);
    setFormErrors({});

    const url = editingLanguage 
      ? `/api/languages/${editingLanguage.id}`
      : '/api/languages';
    
    const method = editingLanguage ? 'put' : 'post';

    router[method](url, formData, {
      onSuccess: () => {
        setIsCreateDialogOpen(false);
        setEditingLanguage(null);
        resetForm();
      },
      onError: (errors) => {
        setFormErrors(errors);
      },
      onFinish: () => {
        setIsSubmitting(false);
      },
    });
  };

  const handleDelete = (language: Language) => {
    router.delete(`/api/languages/${language.id}`, {
      onBefore: () => confirm(`Are you sure you want to delete ${language.name}?`),
    });
  };

  const toggleStatus = (language: Language) => {
    router.put(`/api/languages/${language.id}`, {
      ...language,
      is_active: !language.is_active,
    });
  };

  return (
    <AppLayout>
      <Head title="Languages - Translation Management" />
      
      <div className="space-y-6">
        {/* Header */}
        <div className="flex items-center justify-between">
          <div>
            <h1 className="text-3xl font-bold tracking-tight">Languages</h1>
            <p className="text-muted-foreground">
              Manage available languages for translation projects
            </p>
          </div>
          <Button onClick={openCreateDialog}>
            <Plus className="mr-2 h-4 w-4" />
            Add Language
          </Button>
        </div>

        {/* Stats Cards */}
        <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
          <Card>
            <CardContent className="p-4">
              <div className="flex items-center gap-2">
                <Globe className="h-4 w-4 text-muted-foreground" />
                <div>
                  <div className="text-2xl font-bold">{languages.total}</div>
                  <p className="text-xs text-muted-foreground">Total Languages</p>
                </div>
              </div>
            </CardContent>
          </Card>
          <Card>
            <CardContent className="p-4">
              <div className="flex items-center gap-2">
                <CheckCircle className="h-4 w-4 text-green-600" />
                <div>
                  <div className="text-2xl font-bold">
                    {languages.data.filter(l => l.is_active).length}
                  </div>
                  <p className="text-xs text-muted-foreground">Active</p>
                </div>
              </div>
            </CardContent>
          </Card>
          <Card>
            <CardContent className="p-4">
              <div className="flex items-center gap-2">
                <XCircle className="h-4 w-4 text-red-600" />
                <div>
                  <div className="text-2xl font-bold">
                    {languages.data.filter(l => !l.is_active).length}
                  </div>
                  <p className="text-xs text-muted-foreground">Inactive</p>
                </div>
              </div>
            </CardContent>
          </Card>
          <Card>
            <CardContent className="p-4">
              <div className="flex items-center gap-2">
                <div className="h-4 w-4 bg-primary rounded" />
                <div>
                  <div className="text-2xl font-bold">-</div>
                  <p className="text-xs text-muted-foreground">In Projects</p>
                </div>
              </div>
            </CardContent>
          </Card>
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
                    placeholder="Search languages..."
                    value={search}
                    onChange={(e) => setSearch(e.target.value)}
                    className="pl-10"
                  />
                </div>
              </div>
              <Select value={status} onValueChange={setStatus}>
                <SelectTrigger className="w-full sm:w-[180px]">
                  <SelectValue placeholder="Status" />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="all_languages">All Languages</SelectItem>
                  <SelectItem value="active">Active Only</SelectItem>
                  <SelectItem value="inactive">Inactive Only</SelectItem>
                </SelectContent>
              </Select>
              <div className="flex gap-2">
                <Button onClick={handleFilter}>Apply</Button>
                <Button variant="outline" onClick={clearFilters}>Clear</Button>
              </div>
            </div>
          </CardContent>
        </Card>

        {/* Languages Table */}
        <Card>
          <CardHeader>
            <CardTitle>Languages ({languages.total})</CardTitle>
          </CardHeader>
          <CardContent className="p-0">
            <Table>
              <TableHeader>
                <TableRow>
                  <TableHead>Code</TableHead>
                  <TableHead>Name</TableHead>
                  <TableHead>Native Name</TableHead>
                  <TableHead>Status</TableHead>
                  <TableHead>Projects</TableHead>
                  <TableHead>Created</TableHead>
                  <TableHead className="text-right">Actions</TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                {languages.data.length === 0 ? (
                  <TableRow>
                    <TableCell colSpan={7} className="text-center py-8">
                      <div className="text-muted-foreground">
                        No languages found.
                        <Button 
                          variant="link" 
                          onClick={openCreateDialog}
                          className="ml-1 p-0 h-auto"
                        >
                          Add your first language
                        </Button>
                      </div>
                    </TableCell>
                  </TableRow>
                ) : (
                  languages.data.map((language) => (
                    <TableRow key={language.id}>
                      <TableCell>
                        <code className="px-2 py-1 bg-muted rounded text-sm">
                          {language.code}
                        </code>
                      </TableCell>
                      <TableCell className="font-medium">{language.name}</TableCell>
                      <TableCell>{language.native_name}</TableCell>
                      <TableCell>
                        <Badge 
                          variant={language.is_active ? 'default' : 'secondary'}
                          className="cursor-pointer"
                          onClick={() => toggleStatus(language)}
                        >
                          {language.is_active ? 'Active' : 'Inactive'}
                        </Badge>
                      </TableCell>
                      <TableCell>
                        <span className="text-muted-foreground">
                          {language.projects_count || 0} projects
                        </span>
                      </TableCell>
                      <TableCell className="text-muted-foreground">
                        {new Date(language.created_at).toLocaleDateString()}
                      </TableCell>
                      <TableCell className="text-right">
                        <div className="flex gap-1 justify-end">
                          <Button 
                            variant="outline" 
                            size="sm"
                            onClick={() => openEditDialog(language)}
                          >
                            <Edit className="h-3 w-3" />
                          </Button>
                          <AlertDialog>
                            <AlertDialogTrigger asChild>
                              <Button variant="outline" size="sm">
                                <Trash2 className="h-3 w-3" />
                              </Button>
                            </AlertDialogTrigger>
                            <AlertDialogContent>
                              <AlertDialogHeader>
                                <AlertDialogTitle>Delete Language</AlertDialogTitle>
                                <AlertDialogDescription>
                                  Are you sure you want to delete "{language.name}"? 
                                  This action cannot be undone and may affect existing translation projects.
                                </AlertDialogDescription>
                              </AlertDialogHeader>
                              <AlertDialogFooter>
                                <AlertDialogCancel>Cancel</AlertDialogCancel>
                                <AlertDialogAction 
                                  onClick={() => handleDelete(language)}
                                  className="bg-red-600 hover:bg-red-700"
                                >
                                  Delete
                                </AlertDialogAction>
                              </AlertDialogFooter>
                            </AlertDialogContent>
                          </AlertDialog>
                        </div>
                      </TableCell>
                    </TableRow>
                  ))
                )}
              </TableBody>
            </Table>
          </CardContent>
        </Card>

        {/* Create/Edit Language Dialog */}
        <Dialog 
          open={isCreateDialogOpen || editingLanguage !== null} 
          onOpenChange={(open) => {
            if (!open) {
              setIsCreateDialogOpen(false);
              setEditingLanguage(null);
              resetForm();
            }
          }}
        >
          <DialogContent>
            <DialogHeader>
              <DialogTitle>
                {editingLanguage ? 'Edit Language' : 'Add New Language'}
              </DialogTitle>
              <DialogDescription>
                {editingLanguage 
                  ? 'Update the language information below.'
                  : 'Add a new language to the translation system.'
                }
              </DialogDescription>
            </DialogHeader>
            <form onSubmit={handleSubmit} className="space-y-4">
              <div className="space-y-2">
                <Label htmlFor="code">Language Code *</Label>
                <Input
                  id="code"
                  value={formData.code}
                  onChange={(e) => setFormData({ ...formData, code: e.target.value.toLowerCase() })}
                  placeholder="e.g., en, es, fr"
                  className={formErrors.code ? 'border-red-500' : ''}
                  maxLength={10}
                />
                {formErrors.code && (
                  <p className="text-sm text-red-600">{formErrors.code}</p>
                )}
                <p className="text-xs text-muted-foreground">
                  Use ISO 639-1 language codes (2-3 characters)
                </p>
              </div>

              <div className="space-y-2">
                <Label htmlFor="name">English Name *</Label>
                <Input
                  id="name"
                  value={formData.name}
                  onChange={(e) => setFormData({ ...formData, name: e.target.value })}
                  placeholder="e.g., English, Spanish, French"
                  className={formErrors.name ? 'border-red-500' : ''}
                />
                {formErrors.name && (
                  <p className="text-sm text-red-600">{formErrors.name}</p>
                )}
              </div>

              <div className="space-y-2">
                <Label htmlFor="native_name">Native Name *</Label>
                <Input
                  id="native_name"
                  value={formData.native_name}
                  onChange={(e) => setFormData({ ...formData, native_name: e.target.value })}
                  placeholder="e.g., English, Español, Français"
                  className={formErrors.native_name ? 'border-red-500' : ''}
                />
                {formErrors.native_name && (
                  <p className="text-sm text-red-600">{formErrors.native_name}</p>
                )}
              </div>

              <div className="flex items-center space-x-2">
                <Checkbox
                  id="is_active"
                  checked={formData.is_active}
                  onCheckedChange={(checked) => 
                    setFormData({ ...formData, is_active: checked as boolean })
                  }
                />
                <Label htmlFor="is_active">Active</Label>
                <p className="text-xs text-muted-foreground ml-2">
                  Only active languages can be used in projects
                </p>
              </div>

              <DialogFooter>
                <Button 
                  type="button" 
                  variant="outline" 
                  onClick={() => {
                    setIsCreateDialogOpen(false);
                    setEditingLanguage(null);
                    resetForm();
                  }}
                >
                  Cancel
                </Button>
                <Button type="submit" disabled={isSubmitting}>
                  {isSubmitting 
                    ? (editingLanguage ? 'Updating...' : 'Creating...') 
                    : (editingLanguage ? 'Update Language' : 'Create Language')
                  }
                </Button>
              </DialogFooter>
            </form>
          </DialogContent>
        </Dialog>

        {/* Pagination */}
        {languages.last_page > 1 && (
          <div className="flex items-center justify-between">
            <p className="text-sm text-muted-foreground">
              Showing {((languages.current_page - 1) * languages.per_page) + 1} to{' '}
              {Math.min(languages.current_page * languages.per_page, languages.total)} of{' '}
              {languages.total} results
            </p>
            <div className="flex gap-2">
              {languages.current_page > 1 && (
                <Button 
                  variant="outline" 
                  onClick={() => router.get(`/languages?page=${languages.current_page - 1}`)}
                >
                  Previous
                </Button>
              )}
              {languages.current_page < languages.last_page && (
                <Button 
                  variant="outline"
                  onClick={() => router.get(`/languages?page=${languages.current_page + 1}`)}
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