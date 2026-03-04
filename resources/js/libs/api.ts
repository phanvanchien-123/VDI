/**
 * API client for making JSON requests
 * Handles CSRF tokens, error handling, and common patterns
 * Supports both web routes (session-based) and API routes (token-based)
 */

interface ApiOptions extends RequestInit {
  params?: Record<string, string | number | boolean>;
}

interface ApiResponse<T = any> {
  data: T;
  status: number;
  ok: boolean;
}

class ApiClient {
  private getHeaders(additionalHeaders?: HeadersInit): HeadersInit {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    
    return {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      'X-CSRF-TOKEN': csrfToken || '',
      'X-Requested-With': 'XMLHttpRequest',
      ...additionalHeaders,
    };
  }

  private buildUrl(url: string, params?: Record<string, string | number | boolean>): string {
    if (!params) return url;
    
    const urlObj = new URL(url, window.location.origin);
    Object.entries(params).forEach(([key, value]) => {
      urlObj.searchParams.append(key, String(value));
    });
    
    return urlObj.toString();
  }

  async request<T = any>(
    url: string,
    options: ApiOptions = {}
  ): Promise<ApiResponse<T>> {
    const { params, headers, ...fetchOptions } = options;
    
    try {
      const response = await fetch(this.buildUrl(url, params), {
        ...fetchOptions,
        headers: this.getHeaders(headers),
        credentials: 'same-origin', // Include cookies for Laravel session
      });

      let data: T;
      const contentType = response.headers.get('content-type');
      
      if (contentType && contentType.includes('application/json')) {
        data = await response.json();
      } else if (response.status === 204) {
        data = null as T;
      } else {
        data = await response.text() as T;
      }

      return {
        data,
        status: response.status,
        ok: response.ok,
      };
    } catch (error) {
      console.error('API request failed:', error);
      throw error;
    }
  }

  async get<T = any>(url: string, params?: Record<string, string | number | boolean>): Promise<ApiResponse<T>> {
    return this.request<T>(url, { method: 'GET', params });
  }

  async post<T = any>(url: string, body?: any): Promise<ApiResponse<T>> {
    return this.request<T>(url, {
      method: 'POST',
      body: body ? JSON.stringify(body) : undefined,
    });
  }

  async put<T = any>(url: string, body?: any): Promise<ApiResponse<T>> {
    return this.request<T>(url, {
      method: 'PUT',
      body: body ? JSON.stringify(body) : undefined,
    });
  }

  async patch<T = any>(url: string, body?: any): Promise<ApiResponse<T>> {
    return this.request<T>(url, {
      method: 'PATCH',
      body: body ? JSON.stringify(body) : undefined,
    });
  }

  async delete<T = any>(url: string): Promise<ApiResponse<T>> {
    return this.request<T>(url, { method: 'DELETE' });
  }
}

// Create singleton instance
export const api = new ApiClient();

/**
 * File API methods for web routes (uses Laravel session)
 */
export const fileApi = {
  /**
   * Get signed URL for file preview/download
   */
  async getSignedUrl(fileId: number, expiration?: number): Promise<{ url: string; filename: string; expires_at: string | null }> {
    const params = expiration ? { expiration: expiration.toString() } : undefined;
    const response = await api.get<{ success: boolean; url?: string; filename?: string; expires_at?: string | null; message?: string }>(
      `/files/${fileId}/signed-url`,
      params
    );
    
    if (!response.ok || !response.data.success) {
      const errorMessage = (response.data as any).message || 'Failed to get signed URL';
      throw new Error(errorMessage);
    }
    
    if (!response.data.url || !response.data.filename) {
      throw new Error('Invalid response from server');
    }
    
    return {
      url: response.data.url,
      filename: response.data.filename,
      expires_at: response.data.expires_at || null,
    };
  },

  /**
   * Get file details
   */
  async getFileDetails(fileId: number): Promise<any> {
    const response = await api.get<{ success: boolean; data?: any; message?: string }>(`/files/${fileId}`);
    
    if (!response.ok || !response.data.success) {
      const errorMessage = response.data.message || 'Failed to get file details';
      throw new Error(errorMessage);
    }
    
    if (!response.data.data) {
      throw new Error('Invalid response from server');
    }
    
    return response.data.data;
  },
};
