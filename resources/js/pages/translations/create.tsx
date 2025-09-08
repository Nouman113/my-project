import React, { useState } from 'react';
import { Head, useForm } from '@inertiajs/react';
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
import { Checkbox } from '@/components/ui/checkbox';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { ArrowLeft, Calendar } from 'lucide-react';
import { Link } from '@inertiajs/react';

interface Language {
  id: number;
  code: string;
  name: string;
  native_name: string;
  is_active: boolean;
}

interface Props {
  languages: Language[];
}

interface FormData {
  name: string;
  description: string;
  source_language_id: string;
  target_language_ids: number[];
  deadline: string;
  status: string;
}

export default function CreateTranslationProject({ languages }: Props) {
  const { data, setData, post, processing, errors, reset } = useForm<FormData>({
    name: '',
    description: '',
    source_language_id: '',
    target_language_ids: [],
    deadline: '',
    status: 'active',
  });

  const [selectedTargetLanguages, setSelectedTargetLanguages] = useState<number[]>([]);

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
    post('/translation-projects', {
      onSuccess: () => {
        reset();
        setSelectedTargetLanguages([]);
      },
    });
  };

  const activeLanguages = languages.filter(lang => lang.is_active);
  const availableTargetLanguages = activeLanguages.filter(
    lang => lang.id.toString() !== data.source_language_id
  );

  return (
    <AppLayout>
      <Head title="Create Translation Project" />
      
      <div className="space-y-6">
        <div className="flex items-center gap-4">
          <Link href="/translation-projects">
            <Button variant="outline" size="sm">
              <ArrowLeft className="mr-2 h-4 w-4" />
              Back to Projects
            </Button>
          </Link>
          <div>
            <h1 className="text-3xl font-bold tracking-tight">Create Translation Project</h1>
            <p className="text-muted-foreground">
              Set up a new translation project with source and target languages
            </p>
          </div>
        </div>

        <form onSubmit={handleSubmit} className="space-y-6">
          <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {/* Main Project Details */}
            <div className="lg:col-span-2 space-y-6">
              <Card>
                <CardHeader>
                  <CardTitle>Project Details</CardTitle>
                </CardHeader>
                <CardContent className="space-y-4">
                  <div className="space-y-2">
                    <Label htmlFor="name">Project Name *</Label>
                    <Input
                      id="name"
                      value={data.name}
                      onChange={(e) => setData('name', e.target.value)}
                      placeholder="Enter project name"
                      className={errors.name ? 'border-red-500' : ''}
                    />
                    {errors.name && (
                      <p className="text-sm text-red-500">{errors.name}</p>
                    )}
                  </div>

                  <div className="space-y-2">
                    <Label htmlFor="description">Description</Label>
                    <Textarea
                      id="description"
                      value={data.description}
                      onChange={(e) => setData('description', e.target.value)}
                      placeholder="Describe your translation project"
                      rows={3}
                      className={errors.description ? 'border-red-500' : ''}
                    />
                    {errors.description && (
                      <p className="text-sm text-red-500">{errors.description}</p>
                    )}
                  </div>

                  <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div className="space-y-2">
                      <Label htmlFor="deadline">Deadline (Optional)</Label>
                      <div className="relative">
                        <Calendar className="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400 h-4 w-4" />
                        <Input
                          id="deadline"
                          type="date"
                          value={data.deadline}
                          onChange={(e) => setData('deadline', e.target.value)}
                          className={`pl-10 ${errors.deadline ? 'border-red-500' : ''}`}
                        />
                      </div>
                      {errors.deadline && (
                        <p className="text-sm text-red-500">{errors.deadline}</p>
                      )}
                    </div>

                    <div className="space-y-2">
                      <Label htmlFor="status">Initial Status</Label>
                      <Select value={data.status} onValueChange={(value) => setData('status', value)}>
                        <SelectTrigger className={errors.status ? 'border-red-500' : ''}>
                          <SelectValue placeholder="Select status" />
                        </SelectTrigger>
                        <SelectContent>
                          <SelectItem value="active">Active</SelectItem>
                          <SelectItem value="paused">Paused</SelectItem>
                        </SelectContent>
                      </Select>
                      {errors.status && (
                        <p className="text-sm text-red-500">{errors.status}</p>
                      )}
                    </div>
                  </div>
                </CardContent>
              </Card>

              {/* Target Languages */}
              <Card>
                <CardHeader>
                  <CardTitle>Target Languages</CardTitle>
                  <p className="text-sm text-muted-foreground">
                    Select the languages you want to translate your content into
                  </p>
                </CardHeader>
                <CardContent>
                  {availableTargetLanguages.length === 0 ? (
                    <Alert>
                      <AlertDescription>
                        Please select a source language first to see available target languages.
                      </AlertDescription>
                    </Alert>
                  ) : (
                    <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                      {availableTargetLanguages.map((language) => (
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
                      ))}
                    </div>
                  )}
                  {errors.target_language_ids && (
                    <p className="text-sm text-red-500 mt-2">{errors.target_language_ids}</p>
                  )}
                </CardContent>
              </Card>
            </div>

            {/* Sidebar */}
            <div className="space-y-6">
              <Card>
                <CardHeader>
                  <CardTitle>Source Language</CardTitle>
                  <p className="text-sm text-muted-foreground">
                    The original language of your content
                  </p>
                </CardHeader>
                <CardContent>
                  <Select 
                    value={data.source_language_id} 
                    onValueChange={(value) => {
                      setData('source_language_id', value);
                      // Reset target languages when source changes
                      setSelectedTargetLanguages([]);
                      setData('target_language_ids', []);
                    }}
                  >
                    <SelectTrigger className={errors.source_language_id ? 'border-red-500' : ''}>
                      <SelectValue placeholder="Select source language" />
                    </SelectTrigger>
                    <SelectContent>
                      {activeLanguages.map((language) => (
                        <SelectItem key={language.id} value={language.id.toString()}>
                          {language.name} ({language.native_name})
                        </SelectItem>
                      ))}
                    </SelectContent>
                  </Select>
                  {errors.source_language_id && (
                    <p className="text-sm text-red-500 mt-2">{errors.source_language_id}</p>
                  )}
                </CardContent>
              </Card>

              <Card>
                <CardHeader>
                  <CardTitle>Project Summary</CardTitle>
                </CardHeader>
                <CardContent className="space-y-3">
                  <div className="flex justify-between text-sm">
                    <span className="text-muted-foreground">Source Language:</span>
                    <span>
                      {data.source_language_id 
                        ? activeLanguages.find(l => l.id.toString() === data.source_language_id)?.name || 'Not selected'
                        : 'Not selected'
                      }
                    </span>
                  </div>
                  <div className="flex justify-between text-sm">
                    <span className="text-muted-foreground">Target Languages:</span>
                    <span>{selectedTargetLanguages.length} selected</span>
                  </div>
                  <div className="flex justify-between text-sm">
                    <span className="text-muted-foreground">Status:</span>
                    <span className="capitalize">{data.status}</span>
                  </div>
                  {data.deadline && (
                    <div className="flex justify-between text-sm">
                      <span className="text-muted-foreground">Deadline:</span>
                      <span>{new Date(data.deadline).toLocaleDateString()}</span>
                    </div>
                  )}
                </CardContent>
              </Card>

              <div className="flex flex-col gap-3">
                <Button 
                  type="submit" 
                  disabled={processing}
                  className="w-full"
                >
                  {processing ? 'Creating...' : 'Create Project'}
                </Button>
                <Link href="/translation-projects">
                  <Button variant="outline" className="w-full">
                    Cancel
                  </Button>
                </Link>
              </div>
            </div>
          </div>
        </form>
      </div>
    </AppLayout>
  );
}