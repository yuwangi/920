import React, { useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import {
  getAllPhones,
  updatePhone,
  importCSV,
  excludePhone,
  getExcludedPhones,
  deleteExcluded,
  deletePhone,
} from '../services/api';
import PhoneCard from '../components/PhoneCard';
import LoadingSpinner from '../components/LoadingSpinner';
import Toast from '../components/Toast';
import ConfirmModal from '../components/ConfirmModal';

const AdminDashboard = () => {
  const [activeTab, setActiveTab] = useState('phones');
  const [phones, setPhones] = useState([]);
  const [excludedPhones, setExcludedPhones] = useState([]);
  const [loading, setLoading] = useState(false);
  const [toast, setToast] = useState(null);
  const [editingPhone, setEditingPhone] = useState(null);
  const [csvContent, setCsvContent] = useState('');
  
  // Modal State
  const [modalConfig, setModalConfig] = useState({
    isOpen: false,
    title: '',
    message: '',
    type: 'info',
    onConfirm: () => {},
  });

  const navigate = useNavigate();

  const username = localStorage.getItem('username');

  useEffect(() => {
    if (!localStorage.getItem('token')) {
      navigate('/admin');
      return;
    }

    if (activeTab === 'phones') {
      loadPhones();
    } else if (activeTab === 'excluded') {
      loadExcluded();
    }
  }, [activeTab, navigate]);

  const loadPhones = async () => {
    setLoading(true);
    try {
      const response = await getAllPhones();
      if (response.success) {
        setPhones(response.data.phones);
      }
    } catch (error) {
      showToast('加载失败', 'error');
    } finally {
      setLoading(false);
    }
  };

  const loadExcluded = async () => {
    setLoading(true);
    try {
      const response = await getExcludedPhones();
      if (response.success) {
        setExcludedPhones(response.data);
      }
    } catch (error) {
      showToast('加载失败', 'error');
    } finally {
      setLoading(false);
    }
  };

  const handleExclude = async (phoneId) => {
    try {
      const response = await excludePhone(phoneId, username);
      if (response.success) {
        showToast('已添加到排除列表', 'success');
        loadPhones();
      } else {
        showToast(response.message, 'error');
      }
    } catch (error) {
      showToast('操作失败', 'error');
    }
  };

  const confirmPermanentDelete = (phoneId) => {
    setModalConfig({
      isOpen: true,
      title: '确认永久删除',
      message: '确定要永久删除此记录吗？此操作不可恢复！',
      type: 'danger',
      onConfirm: () => handlePermanentDelete(phoneId),
    });
  };

  const handlePermanentDelete = async (phoneId) => {
    closeModal();
    try {
      const response = await deletePhone(phoneId);
      if (response.success) {
        showToast('记录已永久删除', 'success');
        loadExcluded();
      } else {
        showToast(response.message, 'error');
      }
    } catch (error) {
      showToast('操作失败', 'error');
    }
  };

  const confirmRestore = (excludedId) => {
    setModalConfig({
      isOpen: true,
      title: '确认恢复记录',
      message: '确定要恢复此记录吗？恢复后将重新显示在首页。',
      type: 'success',
      confirmText: '恢复',
      onConfirm: () => handleDeleteExcluded(excludedId),
    });
  };

  const handleDeleteExcluded = async (excludedId) => {
    closeModal();
    try {
      const response = await deleteExcluded(excludedId);
      if (response.success) {
        showToast('已恢复记录', 'success');
        loadExcluded();
      } else {
        showToast(response.message, 'error');
      }
    } catch (error) {
      showToast('操作失败', 'error');
    }
  };

  const closeModal = () => {
    setModalConfig((prev) => ({ ...prev, isOpen: false }));
  };

  const handleUpdate = async (e) => {
    e.preventDefault();
    try {
      const response = await updatePhone(editingPhone.id, editingPhone);
      if (response.success) {
        showToast('更新成功', 'success');
        setEditingPhone(null);
        loadPhones();
      } else {
        showToast(response.message, 'error');
      }
    } catch (error) {
      showToast('更新失败', 'error');
    }
  };

  const handleImport = async (e) => {
    e.preventDefault();
    if (!csvContent.trim()) {
      showToast('请输入 CSV 内容', 'warning');
      return;
    }

    setLoading(true);
    try {
      const response = await importCSV(csvContent);
      if (response.success) {
        showToast(
          `导入成功: ${response.imported} 条记录，去重: ${response.duplicates} 条`,
          'success'
        );
        setCsvContent('');
        loadPhones();
      } else {
        showToast(response.message, 'error');
      }
    } catch (error) {
      showToast('导入失败', 'error');
    } finally {
      setLoading(false);
    }
  };

  const handleLogout = () => {
    localStorage.removeItem('token');
    localStorage.removeItem('username');
    navigate('/admin');
  };

  const showToast = (message, type = 'info') => {
    setToast({ message, type });
  };

  return (
    <div className="min-h-screen bg-gradient-to-br from-blue-50 via-purple-50 to-pink-50">
      {/* Header */}
      <header className="bg-white/80 backdrop-blur-md shadow-md">
        <div className="container mx-auto px-4 py-6">
          <div className="flex justify-between items-center">
            <div>
              <h1 className="text-3xl font-bold bg-gradient-to-r from-primary to-secondary bg-clip-text text-transparent">
                管理员后台
              </h1>
              <p className="text-sm text-gray-600 mt-1">欢迎, {username}</p>
            </div>
            <div className="flex gap-4">
              <button
                onClick={() => navigate('/')}
                className="px-6 py-2 bg-white border-2 border-gray-200 rounded-lg hover:border-primary transition-colors"
              >
                返回首页
              </button>
              <button
                onClick={handleLogout}
                className="px-6 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 transition-colors"
              >
                退出登录
              </button>
            </div>
          </div>
        </div>
      </header>

      {/* Tabs */}
      <div className="container mx-auto px-4 py-6">
        <div className="bg-white rounded-xl shadow-lg p-2 mb-6 flex gap-2">
          <button
            onClick={() => setActiveTab('phones')}
            className={`flex-1 py-3 rounded-lg font-medium transition-all ${
              activeTab === 'phones'
                ? 'bg-gradient-to-r from-primary to-secondary text-white shadow-md'
                : 'text-gray-600 hover:bg-gray-100'
            }`}
          >
            📋 记录管理
          </button>
          <button
            onClick={() => setActiveTab('import')}
            className={`flex-1 py-3 rounded-lg font-medium transition-all ${
              activeTab === 'import'
                ? 'bg-gradient-to-r from-primary to-secondary text-white shadow-md'
                : 'text-gray-600 hover:bg-gray-100'
            }`}
          >
            📤 导入数据
          </button>
          <button
            onClick={() => setActiveTab('excluded')}
            className={`flex-1 py-3 rounded-lg font-medium transition-all ${
              activeTab === 'excluded'
                ? 'bg-gradient-to-r from-primary to-secondary text-white shadow-md'
                : 'text-gray-600 hover:bg-gray-100'
            }`}
          >
            🚫 排除列表
          </button>
        </div>

        {/* Tab Content */}
        <div>
          {/* Phones Tab */}
          {activeTab === 'phones' && (
            <div>
              <h2 className="text-2xl font-bold text-gray-800 mb-6">
                所有记录 ({phones.length})
              </h2>
              {loading ? (
                <LoadingSpinner size="lg" />
              ) : (
                <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                  {phones.map((phone) => (
                    <PhoneCard
                      key={phone.id}
                      phone={phone}
                      showExcludeBtn={true}
                      onExclude={handleExclude}
                      onEdit={setEditingPhone}
                    />
                  ))}
                </div>
              )}
            </div>
          )}

          {/* Import Tab */}
          {activeTab === 'import' && (
            <div className="max-w-3xl mx-auto">
              <div className="bg-white rounded-xl shadow-lg p-8">
                <h2 className="text-2xl font-bold text-gray-800 mb-6">导入 CSV 数据</h2>
                
                <div className="bg-blue-50 rounded-lg p-4 mb-6">
                  <p className="text-sm text-blue-800 font-medium mb-2">CSV 格式说明:</p>
                  <p className="text-xs text-blue-700">
                    每行一条记录，格式: 姓名,电话,公司,地址,备注
                  </p>
                  <p className="text-xs text-blue-700 mt-2">
                    示例: 张三,13800138000,阿里巴巴,北京市朝阳区,技术总监
                  </p>
                </div>

                <form onSubmit={handleImport}>
                  <textarea
                    value={csvContent}
                    onChange={(e) => setCsvContent(e.target.value)}
                    className="w-full h-64 px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-primary focus:outline-none focus:ring-4 focus:ring-primary/20 transition-all font-mono text-sm"
                    placeholder="张三,13800138000,阿里巴巴,北京市朝阳区,技术总监
李四,13900139000,腾讯科技,深圳市南山区,产品经理"
                  ></textarea>

                  <button
                    type="submit"
                    disabled={loading}
                    className="w-full mt-6 py-4 bg-gradient-to-r from-primary to-secondary text-white rounded-xl font-medium hover:shadow-xl transition-all disabled:opacity-50"
                  >
                    {loading ? '导入中...' : '开始导入'}
                  </button>
                </form>
              </div>
            </div>
          )}

          {/* Excluded Tab */}
          {activeTab === 'excluded' && (
            <div>
              <h2 className="text-2xl font-bold text-gray-800 mb-6">
                排除列表 ({excludedPhones.length})
              </h2>
              {loading ? (
                <LoadingSpinner size="lg" />
              ) : (
                <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                  {excludedPhones.map((phone) => (
                    <div key={phone.excluded_id} className="relative group">
                      <PhoneCard phone={phone} />
                      <div className="absolute top-4 right-4 flex gap-2 opacity-0 group-hover:opacity-100 transition-opacity">
                        <button
                          onClick={() => confirmRestore(phone.excluded_id)}
                          className="px-3 py-1.5 bg-green-500 text-white text-sm rounded-lg hover:bg-green-600 transition-colors shadow-lg"
                        >
                          恢复显示
                        </button>
                        <button
                          onClick={() => confirmPermanentDelete(phone.id)}
                          className="px-3 py-1.5 bg-red-500 text-white text-sm rounded-lg hover:bg-red-600 transition-colors shadow-lg"
                        >
                          彻底删除
                        </button>
                      </div>
                      {/* Mobile Visible Actions (Always visible on mobile) */}
                      <div className="md:hidden absolute top-4 right-4 flex gap-2">
                        <button
                          onClick={() => confirmRestore(phone.excluded_id)}
                          className="px-2 py-1 bg-green-500 text-white text-xs rounded hover:bg-green-600"
                        >
                          恢复
                        </button>
                        <button
                          onClick={() => confirmPermanentDelete(phone.id)}
                          className="px-2 py-1 bg-red-500 text-white text-xs rounded hover:bg-red-600"
                        >
                          删除
                        </button>
                      </div>
                    </div>
                  ))}
                </div>
              )}
              {!loading && excludedPhones.length === 0 && (
                <div className="text-center py-20">
                  <p className="text-gray-400 text-xl">暂无排除记录</p>
                </div>
              )}
            </div>
          )}
        </div>
      </div>

      {/* Edit Modal */}
      {editingPhone && (
        <div className="fixed inset-0 bg-black/50 flex items-center justify-center p-4 z-50">
          <div className="bg-white rounded-2xl shadow-2xl p-8 max-w-md w-full animate-slide-up">
            <h3 className="text-2xl font-bold text-gray-800 mb-6">编辑记录</h3>
            <form onSubmit={handleUpdate} className="space-y-4">
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-2">姓名</label>
                <input
                  type="text"
                  value={editingPhone.name || ''}
                  onChange={(e) =>
                    setEditingPhone({ ...editingPhone, name: e.target.value })
                  }
                  className="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-primary focus:outline-none transition-all"
                />
              </div>
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-2">电话</label>
                <input
                  type="text"
                  value={editingPhone.phone || ''}
                  onChange={(e) =>
                    setEditingPhone({ ...editingPhone, phone: e.target.value })
                  }
                  className="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-primary focus:outline-none transition-all"
                />
              </div>
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-2">公司</label>
                <input
                  type="text"
                  value={editingPhone.company || ''}
                  onChange={(e) =>
                    setEditingPhone({ ...editingPhone, company: e.target.value })
                  }
                  className="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-primary focus:outline-none transition-all"
                />
              </div>
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-2">地址</label>
                <input
                  type="text"
                  value={editingPhone.address || ''}
                  onChange={(e) =>
                    setEditingPhone({ ...editingPhone, address: e.target.value })
                  }
                  className="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-primary focus:outline-none transition-all"
                />
              </div>
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-2">备注</label>
                <input
                  type="text"
                  value={editingPhone.note || ''}
                  onChange={(e) =>
                    setEditingPhone({ ...editingPhone, note: e.target.value })
                  }
                  className="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-primary focus:outline-none transition-all"
                />
              </div>
              <div className="flex gap-4 mt-6">
                <button
                  type="button"
                  onClick={() => setEditingPhone(null)}
                  className="flex-1 py-3 bg-gray-200 text-gray-700 rounded-xl hover:bg-gray-300 transition-colors"
                >
                  取消
                </button>
                <button
                  type="submit"
                  className="flex-1 py-3 bg-gradient-to-r from-primary to-secondary text-white rounded-xl hover:shadow-xl transition-all"
                >
                  保存
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* Confirmation Modal */}
      <ConfirmModal
        isOpen={modalConfig.isOpen}
        title={modalConfig.title}
        message={modalConfig.message}
        type={modalConfig.type}
        confirmText={modalConfig.confirmText}
        onClose={closeModal}
        onConfirm={modalConfig.onConfirm}
      />

      {/* Toast */}
      {toast && (
        <Toast
          message={toast.message}
          type={toast.type}
          onClose={() => setToast(null)}
        />
      )}
    </div>
  );
};

export default AdminDashboard;
