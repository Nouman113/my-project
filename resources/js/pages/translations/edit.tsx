import React, { useState } from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { ArrowLeft, Save, X } from 'lucide-react';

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
  source_language_id: number;
  source_language: Language;
  target_language_ids: number[];
  target_languages: Language[];
  status: 'active' | 'completed' | 'paused';
  deadline?: string;
  created_at: string;
}

interface Props {
  project: TranslationProject;
  languages: Language[];
}

export default function EditTranslationProject({ project, languages }: Props) {
  const [selectedTargetLanguages, setSelectedTargetLanguages] = useState<number[]>(
    project.target_language_ids || []
  );

  const { data, setData, put, processing, errors, reset } = useForm({
    name: project.name || '',
    description: project.description || '',
    source_language_id: project.source_language_id?.toString() || '',
    target_language_ids: project.target_language_ids || [],
    status: project.status || 'active',
    deadline: project.deadline ? project.deadline.split('T')[0] : '',
  });

  const handleTargetLanguageChange = (languageId: number, checked: boolean) => {
    let updatedLanguages;
    if (checked) {
      updatedLanguages = [...selectedTargetLanguages, languageId];
    } else {
      updatedLanguages = selectedTargetLanguages.filter(id => id !== languageId);
    }
    setSelectedTargetLanguages(updatedLanguages);
    setData('target_language_ids', updatedLanguages);
  };

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    put(`/translation-projects/${project.id}`, {
      onSuccess: () => {
        // Redirect will be handled by the controller
      },
    });
  };

  const availableTargetLanguages = languages.filter(
    lang => lang.is_active && lang.id.toString() !== data.source_language_id
  );

  return (
    <AppLayout>
      <Head title={`Edit ${project.name} - Translation Project`} />
      
      <div className="space-y-6">
        {/* Header */}
        <div className="flex items-center gap-4">
          <Link href={`/translation-projects/${project.id}`}>
            <Button variant="outline" size="sm">
              <ArrowLeft className="mr-2 h-4 w-4" />
              Back to Project
            </Button>
          </Link>
          <div className="flex-1">
            <h1 className="text-3xl font-bold tracking-tight">Edit Translation Project</h1>
            <p className="text-muted-foreground">Update project settings and configuration</p>
          </div>
        </div>

        {/* Form */}
        <Card>
          <CardHeader>
            <CardTitle>Project Details</CardTitle>
          </CardHeader>
          <CardContent>
            <form onSubmit={handleSubmit} className="space-y-6">
              {/* Project Name */}
              <div className="space-y-2">
                <Label htmlFor="name">Project Name *</Label>
                <Input
                  id="name"
                  type="text"
                  value={data.name}
                  onChange={(e) => setData('name', e.target.value)}
                  placeholder="Enter project name"
                  className={errors.name ? 'border-red-500' : ''}
                />
                {errors.name && (
                  <p className="text-sm text-red-600">{errors.name}</p>
                )}
              </div>

              {/* Description */}
              <div className="space-y-2">
                <Label htmlFor="description">Description</Label>
                <Textarea
                  id="description"
                  value={data.description}
                  onChange={(e) => setData('description', e.target.value)}
                  placeholder="Enter project description"
                  rows={3}
                  className={errors.description ? 'border-red-500' : ''}
                />
                {errors.description && (
                  <p className="text-sm text-red-600">{errors.description}</p>
                )}
              </div>

              {/* Source Language */}
              <div className="space-y-2">
                <Label htmlFor="source_language_id">Source Language *</Label>
                <Select 
                  value={data.source_language_id} 
                  onValueChange={(value) => {
                    setData('source_language_id', value);
                    // Remove source language from target languages if selected
                    const sourceId = parseInt(value);
                    if (selectedTargetLanguages.includes(sourceId)) {
                      const updatedTargets = selectedTargetLanguages.filter(id => id !== sourceId);
                      setSelectedTargetLanguages(updatedTargets);
                      setData('target_language_ids', updatedTargets);
                    }
                  }}
                >
                  <SelectTrigger className={errors.source_language_id ? 'border-red-500' : ''}>
                    <SelectValue placeholder="Select source language" />
                  </SelectTrigger>
                  <SelectContent>
                    {languages
                      .filter(lang => lang.is_active)
                      .map((language) => (
                        <SelectItem key={language.id} value={language.id.toString()}>
                          {language.name} ({language.native_name})
                        </SelectItem>
                      ))
                    }
                  </SelectContent>
                </Select>
                {errors.source_language_id && (
                  <p className="text-sm text-red-600">{errors.source_language_id}</p>
                )}
              </div>

              {/* Target Languages */}
              <div className="space-y-2">
                <Label>Target Languages *</Label>
                <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3 p-4 border rounded-lg max-h-60 overflow-y-auto">
                  {availableTargetLanguages.length === 0 ? (
                    <p className="text-sm text-muted-foreground col-span-full">
                      Please select a source language first
                    </p>
                  ) : (
                    availableTargetLanguages.map((language) => (
                      <div key={language.id} className="flex items-center space-x-2">
                        <Checkbox
                          id={`target-${language.id}`}
                          checked={selectedTargetLanguages.includes(language.id)}
                          onCheckedChange={(checked) => 
                            handleTargetLanguageChange(language.id, checked as boolean)
                          }
                        />
                        <Label 
                          htmlFor={`target-${language.id}`} 
                          className="text-sm font-normal cursor-pointer"
                        >
                          {language.name} ({language.native_name})
                        </Label>
                      </div>
                    ))
                  )}
                </div>
                {selectedTargetLanguages.length === 0 && (
                  <p className="text-sm text-muted-foreground">
                    Select at least one target language
                  </p>
                )}
                {errors.target_language_ids && (
                  <p className="text-sm text-red-600">{errors.target_language_ids}</p>
                )}
              </div>

              {/* Status */}
              <div className="space-y-2">
                <Label htmlFor="status">Status *</Label>
                <Select value={data.status} onValueChange={(value) => setData('status', value as 'active' | 'completed' | 'paused')}>
                  <SelectTrigger className={errors.status ? 'border-red-500' : ''}>
                    <SelectValue placeholder="Select project status" />
                  </SelectTrigger>
                  <SelectContent>
                    <SelectItem value="active">Active</SelectItem>
                    <SelectItem value="paused">Paused</SelectItem>
                    <SelectItem value="completed">Completed</SelectItem>
                  </SelectContent>
                </Select>
                {errors.status && (
                  <p className="text-sm text-red-600">{errors.status}</p>
                )}
              </div>

              {/* Deadline */}
              <div className="space-y-2">
                <Label htmlFor="deadline">Deadline (Optional)</Label>
                <Input
                  id="deadline"
                  type="date"
                  value={data.deadline}
                  onChange={(e) => setData('deadline', e.target.value)}
                  min={new Date().toISOString().split('T')[0]}
                  className={errors.deadline ? 'border-red-500' : ''}
                />
                {errors.deadline && (
                  <p className="text-sm text-red-600">{errors.deadline}</p>
                )}
              </div>

              {/* Warning for existing translations */}
              {project.target_languages.length > 0 && (
                <Alert>
                  <AlertDescription>
                    <strong>Note:</strong> Changing target languages may affect existing translations. 
                    Removing a language will not delete existing translations, but they won't be visible in the interface.
                  </AlertDescription>
                </Alert>
              )}

              {/* Form Actions */}
              <div className="flex items-center gap-4 pt-4">
                <Button type="submit" disabled={processing}>
                  <Save className="mr-2 h-4 w-4" />
                  {processing ? 'Updating...' : 'Update Project'}
                </Button>
                <Link href={`/translation-projects/${project.id}`}>
                  <Button type="button" variant="outline">
                    <X className="mr-2 h-4 w-4" />
                    Cancel
                  </Button>
                </Link>
                <Button 
                  type="button" 
                  variant="ghost" 
                  onClick={() => reset()}
                  disabled={processing}
                >
                  Reset Changes
                </Button>
              </div>
            </form>
          </CardContent>
        </Card>

        {/* Project Statistics */}
        <Card>
          <CardHeader>
            <CardTitle>Current Project Statistics</CardTitle>
          </CardHeader>
          <CardContent>
            <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
              <div className="text-center p-4 bg-muted rounded-lg">
                <div className="text-2xl font-bold">{project.target_languages.length}</div>
                <p className="text-sm text-muted-foreground">Current Target Languages</p>
              </div>
              <div className="text-center p-4 bg-muted rounded-lg">
                <div className="text-2xl font-bold">-</div>
                <p className="text-sm text-muted-foreground">Translation Keys</p>
              </div>
              <div className="text-center p-4 bg-muted rounded-lg">
                <div className="text-2xl font-bold">-</div>
                <p className="text-sm text-muted-foreground">Completion Rate</p>
              </div>
            </div>
          </CardContent>
        </Card>
      </div>
    </AppLayout>
  );
}