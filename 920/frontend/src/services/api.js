import axios from 'axios';

// 创建 axios 实例
const api = axios.create({
  baseURL: '/api',
  timeout: 10000,
  headers: {
    'Content-Type': 'application/json'
  }
});

// 请求拦截器
api.interceptors.request.use(
  (config) => {
    // 从 localStorage 获取 token
    const token = localStorage.getItem('token');
    if (token) {
      config.headers.Authorization = `Bearer ${token}`;
    }
    return config;
  },
  (error) => {
    return Promise.reject(error);
  }
);

// 响应拦截器
api.interceptors.response.use(
  (response) => {
    return response.data;
  },
  (error) => {
    console.error('API Error:', error);
    return Promise.reject(error);
  }
);

// ========== 公共 API ==========

export const getRandomPhones = () => {
  return api.get('/phones/random');
};

export const searchPhones = (keyword) => {
  return api.get('/phones/search', { params: { keyword } });
};

export const getHotKeywords = () => {
  return api.get('/search-keywords/hot');
};

// ========== 管理员 API ==========

export const adminLogin = (username, password) => {
  return api.post('/admin/login', { username, password });
};

export const getAllPhones = (page = 1, limit = 50) => {
  return api.get('/admin/phones', { params: { page, limit } });
};

export const updatePhone = (id, data) => {
  return api.put(`/admin/phones/${id}`, data);
};

export const importCSV = (csvContent) => {
  return api.post('/admin/phones/import', { csvContent });
};

export const excludePhone = (id, excludedBy = 'admin') => {
  return api.post(`/admin/phones/${id}/exclude`, { excludedBy });
};

export const getExcludedPhones = () => {
  return api.get('/admin/excluded');
};

export const deleteExcluded = (id) => {
  return api.delete(`/admin/excluded/${id}`);
};

export const deletePhone = (id) => {
  return api.delete(`/admin/phones/${id}`);
};

export const getLogs = (limit = 50) => {
  return api.get('/admin/logs', { params: { limit } });
};

export default api;
