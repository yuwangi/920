import React, { useEffect, useState } from 'react';
import { getRandomPhones, searchPhones } from '../services/api';
import PhoneCard from '../components/PhoneCard';
import SearchBar from '../components/SearchBar';
import HotKeywords from '../components/HotKeywords';
import LoadingSpinner from '../components/LoadingSpinner';
import Toast from '../components/Toast';
import { Link } from 'react-router-dom';

const HomePage = () => {
  const [phones, setPhones] = useState([]);
  const [loading, setLoading] = useState(true);
  const [searchKeyword, setSearchKeyword] = useState('');
  const [toast, setToast] = useState(null);
  const [isSearchMode, setIsSearchMode] = useState(false);

  useEffect(() => {
    loadRandomPhones();
  }, []);

  const loadRandomPhones = async () => {
    setLoading(true);
    setIsSearchMode(false);
    try {
      const response = await getRandomPhones();
      if (response.success) {
        setPhones(response.data);
      }
    } catch (error) {
      showToast('加载失败，请稍后重试', 'error');
    } finally {
      setLoading(false);
    }
  };

  const handleSearch = async () => {
    if (!searchKeyword.trim()) {
      showToast('请输入搜索关键词', 'warning');
      return;
    }

    setLoading(true);
    setIsSearchMode(true);
    try {
      const response = await searchPhones(searchKeyword);
      if (response.success) {
        setPhones(response.data);
        if (response.data.length === 0) {
          showToast('未找到相关记录', 'info');
        }
      }
    } catch (error) {
      showToast('搜索失败，请稍后重试', 'error');
    } finally {
      setLoading(false);
    }
  };

  const handleKeywordClick = (keyword) => {
    setSearchKeyword(keyword);
    setTimeout(() => handleSearch(), 100);
  };

  const showToast = (message, type = 'info') => {
    setToast({ message, type });
  };

  return (
    <div className="min-h-screen bg-gradient-to-br from-blue-50 via-purple-50 to-pink-50">
      {/* Header */}
      <header className="bg-white/80 backdrop-blur-md shadow-md sticky top-0 z-10">
        <div className="container mx-auto px-4 py-6">
          <div className="flex justify-between items-center">
            <h1 className="text-3xl font-bold bg-gradient-to-r from-primary to-secondary bg-clip-text text-transparent">
              📞 电话号码查询系统
            </h1>
            <Link
              to="/admin"
              className="px-6 py-2 bg-gradient-to-r from-primary to-secondary text-white rounded-lg hover:shadow-lg transition-all duration-200"
            >
              管理员登录
            </Link>
          </div>
        </div>
      </header>

      {/* Main Content */}
      <main className="container mx-auto px-4 py-12">
        {/* Search Section */}
        <div className="max-w-3xl mx-auto mb-12 animate-slide-up">
          <SearchBar
            value={searchKeyword}
            onChange={setSearchKeyword}
            onSearch={handleSearch}
          />
        </div>

        {/* Hot Keywords */}
        <div className="max-w-3xl mx-auto mb-8">
          <HotKeywords onKeywordClick={handleKeywordClick} />
        </div>

        {/* Results Header */}
        <div className="flex justify-between items-center mb-6">
          <h2 className="text-2xl font-bold text-gray-800">
            {isSearchMode ? `搜索结果 (${phones.length})` : '随机记录'}
          </h2>
          {isSearchMode && (
            <button
              onClick={loadRandomPhones}
              className="px-6 py-2 bg-white rounded-lg hover:bg-gray-50 transition-colors shadow-md"
            >
              返回首页
            </button>
          )}
        </div>

        {/* Phone Cards Grid */}
        {loading ? (
          <LoadingSpinner size="lg" />
        ) : (
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            {phones.map((phone) => (
              <PhoneCard key={phone.id} phone={phone} />
            ))}
          </div>
        )}

        {!loading && phones.length === 0 && (
          <div className="text-center py-20">
            <p className="text-gray-400 text-xl">暂无记录</p>
          </div>
        )}
      </main>

      {/* Toast Notifications */}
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

export default HomePage;
