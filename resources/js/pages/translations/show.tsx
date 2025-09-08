import React, { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Badge } from '@/components/ui/badge';
import { Textarea } from '@/components/ui/textarea';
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
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
  DialogTrigger,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Alert, AlertDescription } from '@/components/ui/alert';
import {
  ArrowLeft,
  Plus,
  Edit,
  Trash2,
  Check,
  X,
  Search,
  Filter,
  Download,
  Upload,
  BarChart3,
} from 'lucide-react';

interface Language {
  id: number;
  code: string;
  name: string;
  native_name: string;
  is_active: boolean;
}

interface User {
  id: number;
  name: string;
  email: string;
}

interface Translation {
  id: number;
  language_id: number;
  translated_text: string;
  status: 'draft' | 'pending_review' | 'approved' | 'rejected';
  translator?: User;
  reviewer?: User;
  reviewer_notes?: string;
  reviewed_at?: string;
  created_at: string;
  updated_at: string;
}

interface TranslationKey {
  id: number;
  key: string;
  source_text: string;
  context?: string;
  metadata?: Record<string, any>;
  translations: Translation[];
  completion_percentage: number;
  created_at: string;
}

interface TranslationProject {
  id: number;
  name: string;
  description: string;
  source_language: Language;
  target_language_ids: number[];
  target_languages: Language[];
  status: 'active' | 'completed' | 'paused';
  deadline?: string;
  created_at: string;
  completion_percentage: number;
  total_keys: number;
  translated_keys: number;
}

interface Props {
  project: TranslationProject;
  keys: {
    data: TranslationKey[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
  };
  languages: Language[];
  filters: {
    search?: string;
    completion?: string;
    language?: string;
  };
}

const statusColors = {
  draft: 'bg-gray-100 text-gray-800',
  pending_review: 'bg-yellow-100 text-yellow-800',
  approved: 'bg-green-100 text-green-800',
  rejected: 'bg-red-100 text-red-800',
};

const projectStatusColors = {
  active: 'bg-green-100 text-green-800',
  completed: 'bg-blue-100 text-blue-800',
  paused: 'bg-yellow-100 text-yellow-800',
};

export default function ShowTranslationProject({ project, keys, languages, filters }: Props) {
  const [search, setSearch] = useState(filters.search || '');
  const [completion, setCompletion] = useState(filters.completion || '');
  const [selectedLanguage, setSelectedLanguage] = useState(filters.language || '');
  const [selectedKey, setSelectedKey] = useState<TranslationKey | null>(null);
  const [isAddKeyDialogOpen, setIsAddKeyDialogOpen] = useState(false);
  const [isTranslationDialogOpen, setIsTranslationDialogOpen] = useState(false);
  const [selectedTranslation, setSelectedTranslation] = useState<Translation | null>(null);

  const handleFilter = () => {
    router.get(`/translation-projects/${project.id}`, {
      search: search || undefined,
      completion: completion || undefined,
      language: selectedLanguage || undefined,
    }, {
      preserveState: true,
      preserveScroll: true,
    });
  };

  const clearFilters = () => {
    setSearch('');
    setCompletion('');
    setSelectedLanguage('');
    router.get(`/translation-projects/${project.id}`);
  };

  const getTranslationForLanguage = (key: TranslationKey, languageId: number): Translation | undefined => {
    return key.translations.find(t => t.language_id === languageId);
  };

  const handleApproveTranslation = (translation: Translation) => {
    router.post(`/api/translation-projects/${project.id}/keys/${selectedKey?.id}/translations/${translation.id}/approve`, {}, {
      onSuccess: () => {
        setIsTranslationDialogOpen(false);
        setSelectedTranslation(null);
      }
    });
  };

  const handleRejectTranslation = (translation: Translation, notes: string) => {
    router.post(`/api/translation-projects/${project.id}/keys/${selectedKey?.id}/translations/${translation.id}/reject`, {
      reviewer_notes: notes
    }, {
      onSuccess: () => {
        setIsTranslationDialogOpen(false);
        setSelectedTranslation(null);
      }
    });
  };

  return (
    <AppLayout>
      <Head title={`${project.name} - Translation Project`} />
      
      <div className="space-y-6">
        {/* Header */}
        <div className="flex items-center gap-4">
          <Link href="/translation-projects">
            <Button variant="outline" size="sm">
              <ArrowLeft className="mr-2 h-4 w-4" />
              Back to Projects
            </Button>
          </Link>
          <div className="flex-1">
            <h1 className="text-3xl font-bold tracking-tight">{project.name}</h1>
            <p className="text-muted-foreground">{project.description}</p>
          </div>
          <div className="flex gap-2">
            <Button variant="outline">
              <BarChart3 className="mr-2 h-4 w-4" />
              Statistics
            </Button>
            <Button variant="outline">
              <Download className="mr-2 h-4 w-4" />
              Export
            </Button>
            <Button variant="outline">
              <Upload className="mr-2 h-4 w-4" />
              Import
            </Button>
          </div>
        </div>

        {/* Project Info Cards */}
        <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
          <Card>
            <CardContent className="p-4">
              <div className="text-2xl font-bold">{project.completion_percentage}%</div>
              <p className="text-xs text-muted-foreground">Completion</p>
            </CardContent>
          </Card>
          <Card>
            <CardContent className="p-4">
              <div className="text-2xl font-bold">{project.total_keys}</div>
              <p className="text-xs text-muted-foreground">Total Keys</p>
            </CardContent>
          </Card>
          <Card>
            <CardContent className="p-4">
              <div className="text-2xl font-bold">{project.target_languages.length}</div>
              <p className="text-xs text-muted-foreground">Target Languages</p>
            </CardContent>
          </Card>
          <Card>
            <CardContent className="p-4">
              <div className="text-2xl font-bold">
                <Badge className={projectStatusColors[project.status] || 'bg-gray-100 text-gray-800'}>
                  {project.status.charAt(0).toUpperCase() + project.status.slice(1)}
                </Badge>
              </div>
              <p className="text-xs text-muted-foreground">Status</p>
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
                    placeholder="Search translation keys..."
                    value={search}
                    onChange={(e) => setSearch(e.target.value)}
                    className="pl-10"
                  />
                </div>
              </div>
              <Select value={completion} onValueChange={setCompletion}>
                <SelectTrigger className="w-full sm:w-[180px]">
                  <SelectValue placeholder="Completion" />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="all_keys">All Keys</SelectItem>
                  <SelectItem value="completed">Completed</SelectItem>
                  <SelectItem value="partial">Partially Translated</SelectItem>
                  <SelectItem value="untranslated">Untranslated</SelectItem>
                </SelectContent>
              </Select>
              <Select value={selectedLanguage} onValueChange={setSelectedLanguage}>
                <SelectTrigger className="w-full sm:w-[180px]">
                  <SelectValue placeholder="Language" />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="all_languages">All Languages</SelectItem>
                  {project.target_languages.map((lang) => (
                    <SelectItem key={lang.id} value={lang.id.toString()}>
                      {lang.name}
                    </SelectItem>
                  ))}
                </SelectContent>
              </Select>
              <div className="flex gap-2">
                <Button onClick={handleFilter}>Apply</Button>
                <Button variant="outline" onClick={clearFilters}>Clear</Button>
              </div>
            </div>
          </CardContent>
        </Card>

        {/* Translation Keys */}
        <Card>
          <CardHeader>
            <div className="flex items-center justify-between">
              <CardTitle>Translation Keys</CardTitle>
              <Dialog open={isAddKeyDialogOpen} onOpenChange={setIsAddKeyDialogOpen}>
                <DialogTrigger asChild>
                  <Button>
                    <Plus className="mr-2 h-4 w-4" />
                    Add Key
                  </Button>
                </DialogTrigger>
                <DialogContent>
                  <DialogHeader>
                    <DialogTitle>Add Translation Key</DialogTitle>
                    <DialogDescription>
                      Create a new translation key for this project.
                    </DialogDescription>
                  </DialogHeader>
                  {/* Add Key Form would go here */}
                </DialogContent>
              </Dialog>
            </div>
          </CardHeader>
          <CardContent className="p-0">
            <Table>
              <TableHeader>
                <TableRow>
                  <TableHead>Key</TableHead>
                  <TableHead>Source Text</TableHead>
                  <TableHead>Progress</TableHead>
                  {project.target_languages.map((lang) => (
                    <TableHead key={lang.id}>{lang.name}</TableHead>
                  ))}
                  <TableHead className="text-right">Actions</TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                {keys.data.length === 0 ? (
                  <TableRow>
                    <TableCell colSpan={4 + project.target_languages.length} className="text-center py-8">
                      <div className="text-muted-foreground">
                        No translation keys found.
                        <Button 
                          variant="link" 
                          onClick={() => setIsAddKeyDialogOpen(true)}
                          className="ml-1 p-0 h-auto"
                        >
                          Add your first key
                        </Button>
                      </div>
                    </TableCell>
                  </TableRow>
                ) : (
                  keys.data.map((key) => (
                    <TableRow key={key.id}>
                      <TableCell>
                        <div className="font-mono text-sm">{key.key}</div>
                        {key.context && (
                          <p className="text-xs text-muted-foreground mt-1">{key.context}</p>
                        )}
                      </TableCell>
                      <TableCell>
                        <div className="max-w-xs truncate">{key.source_text}</div>
                      </TableCell>
                      <TableCell>
                        <div className="flex items-center gap-2">
                          <div className="w-16 bg-gray-200 rounded-full h-2">
                            <div 
                              className="bg-primary h-2 rounded-full" 
                              style={{ width: `${key.completion_percentage}%` }}
                            />
                          </div>
                          <span className="text-xs text-muted-foreground">
                            {key.completion_percentage}%
                          </span>
                        </div>
                      </TableCell>
                      {project.target_languages.map((lang) => {
                        const translation = getTranslationForLanguage(key, lang.id);
                        return (
                          <TableCell key={lang.id}>
                            {translation ? (
                              <div className="space-y-1">
                                <Badge className={statusColors[translation.status]}>
                                  {translation.status.replace('_', ' ')}
                                </Badge>
                                <div className="text-xs text-muted-foreground truncate max-w-32">
                                  {translation.translated_text}
                                </div>
                              </div>
                            ) : (
                              <Badge variant="outline">Not translated</Badge>
                            )}
                          </TableCell>
                        );
                      })}
                      <TableCell className="text-right">
                        <div className="flex gap-1 justify-end">
                          <Button 
                            variant="outline" 
                            size="sm"
                            onClick={() => {
                              setSelectedKey(key);
                              setIsTranslationDialogOpen(true);
                            }}
                          >
                            <Edit className="h-3 w-3" />
                          </Button>
                          <Button variant="outline" size="sm">
                            <Trash2 className="h-3 w-3" />
                          </Button>
                        </div>
                      </TableCell>
                    </TableRow>
                  ))
                )}
              </TableBody>
            </Table>
          </CardContent>
        </Card>

        {/* Translation Dialog */}
        <Dialog open={isTranslationDialogOpen} onOpenChange={setIsTranslationDialogOpen}>
          <DialogContent className="max-w-4xl">
            <DialogHeader>
              <DialogTitle>Manage Translations</DialogTitle>
              <DialogDescription>
                {selectedKey && `Key: ${selectedKey.key}`}
              </DialogDescription>
            </DialogHeader>
            {selectedKey && (
              <div className="space-y-4">
                <div className="p-4 bg-muted rounded-lg">
                  <Label className="text-sm font-medium">Source Text ({project.source_language.name})</Label>
                  <p className="mt-1">{selectedKey.source_text}</p>
                  {selectedKey.context && (
                    <p className="text-sm text-muted-foreground mt-2">Context: {selectedKey.context}</p>
                  )}
                </div>
                
                <Tabs defaultValue={project.target_languages[0]?.id.toString()}>
                  <TabsList>
                    {project.target_languages.map((lang) => (
                      <TabsTrigger key={lang.id} value={lang.id.toString()}>
                        {lang.name}
                      </TabsTrigger>
                    ))}
                  </TabsList>
                  
                  {project.target_languages.map((lang) => {
                    const translation = getTranslationForLanguage(selectedKey, lang.id);
                    return (
                      <TabsContent key={lang.id} value={lang.id.toString()} className="space-y-4">
                        {translation ? (
                          <div className="space-y-4">
                            <div>
                              <Label>Translation</Label>
                              <Textarea 
                                value={translation.translated_text} 
                                readOnly
                                className="mt-1"
                              />
                            </div>
                            <div className="flex items-center justify-between">
                              <Badge className={statusColors[translation.status]}>
                                {translation.status.replace('_', ' ')}
                              </Badge>
                              {translation.status === 'pending_review' && (
                                <div className="flex gap-2">
                                  <Button 
                                    size="sm" 
                                    onClick={() => handleApproveTranslation(translation)}
                                  >
                                    <Check className="mr-1 h-3 w-3" />
                                    Approve
                                  </Button>
                                  <Button 
                                    size="sm" 
                                    variant="destructive"
                                    onClick={() => {
                                      const notes = prompt('Rejection notes:');
                                      if (notes) handleRejectTranslation(translation, notes);
                                    }}
                                  >
                                    <X className="mr-1 h-3 w-3" />
                                    Reject
                                  </Button>
                                </div>
                              )}
                            </div>
                            {translation.reviewer_notes && (
                              <Alert>
                                <AlertDescription>
                                  <strong>Reviewer Notes:</strong> {translation.reviewer_notes}
                                </AlertDescription>
                              </Alert>
                            )}
                          </div>
                        ) : (
                          <div className="text-center py-8 text-muted-foreground">
                            No translation available for {lang.name}
                            <br />
                            <Button className="mt-2" size="sm">
                              Add Translation
                            </Button>
                          </div>
                        )}
                      </TabsContent>
                    );
                  })}
                </Tabs>
              </div>
            )}
          </DialogContent>
        </Dialog>

        {/* Pagination */}
        {keys.last_page > 1 && (
          <div className="flex items-center justify-between">
            <p className="text-sm text-muted-foreground">
              Showing {((keys.current_page - 1) * keys.per_page) + 1} to{' '}
              {Math.min(keys.current_page * keys.per_page, keys.total)} of{' '}
              {keys.total} results
            </p>
            <div className="flex gap-2">
              {keys.current_page > 1 && (
                <Button 
                  variant="outline" 
                  onClick={() => router.get(`/translation-projects/${project.id}?page=${keys.current_page - 1}`)}
                >
                  Previous
                </Button>
              )}
              {keys.current_page < keys.last_page && (
                <Button 
                  variant="outline"
                  onClick={() => router.get(`/translation-projects/${project.id}?page=${keys.current_page + 1}`)}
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