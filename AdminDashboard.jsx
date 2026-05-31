import React, { useState, useEffect } from 'react';
import { 
  Shield, Users, DollarSign, Activity, FileCheck, 
  Search, Bell, ChevronRight, UserPlus, Flag, Download, Settings, 
  MoreVertical, Menu, ArrowUpRight, ArrowDownRight, ArrowRight
} from 'lucide-react';
import { 
  AreaChart, Area, XAxis, Tooltip as RechartsTooltip, ResponsiveContainer,
  LineChart, Line, BarChart, Bar, PieChart, Pie, Cell, CartesianGrid
} from 'recharts';

// --- MOCK DATA ---
const KPI_DATA = [
  { id: 1, label: 'Total Registered Users', value: '4', trend: '+12%', trendUp: true, type: 'line', color: '#6366F1', data: [2, 3, 3, 4, 4] },
  { id: 2, label: 'Active Personas', value: '1', trend: '0%', trendUp: null, type: 'bar', color: '#6B7280', data: [1, 1, 1, 1, 1] },
  { id: 3, label: 'Monthly Recurring Rev', value: '$0.00', trend: '0%', trendUp: null, type: 'line', color: '#6366F1', data: [0, 0, 0, 0, 0] },
  { id: 4, label: 'Total Conversations Today', value: '0', trend: '0%', trendUp: null, type: 'bar', color: '#6366F1', data: [0, 0, 0, 0, 0] },
  { id: 5, label: 'Voice Clones Pending', value: '0', badge: 'orange' },
  { id: 6, label: 'Content Moderation Queue', value: '0', badge: 'green' },
  { id: 7, label: 'API Cost This Month', value: '$0.00', type: 'area', color: '#6366F1', data: [0, 0, 0, 0, 0] },
  { id: 8, label: 'System Health', value: 'Live', badge: 'pulse' },
];

const VOL_DATA = [
  { name: 'Mon', value: 120 }, { name: 'Tue', value: 210 }, { name: 'Wed', value: 180 },
  { name: 'Thu', value: 240 }, { name: 'Fri', value: 280 }, { name: 'Sat', value: 230 }, { name: 'Sun', value: 310 }
];

const REV_DATA = [
  { name: 'Free', value: 400, color: '#6366F1' },
  { name: 'Pro', value: 300, color: '#8B5CF6' },
  { name: 'Enterprise', value: 300, color: '#06B6D4' }
];

const HEALTH_DATA = [
  { id: 1, label: 'App Server', status: 'Laravel Responding', state: 'green' },
  { id: 2, label: 'Database', status: 'Connected', state: 'green' },
  { id: 3, label: 'Redis', status: 'Connected', state: 'green' },
  { id: 4, label: 'Horizon', status: 'Unavailable', state: 'amber' },
  { id: 5, label: 'Response Time', status: '3ms', state: 'green' }
];

const USERS_DATA = [
  { id: 1, name: 'Alice Smith', email: 'alice@example.com', role: 'Admin', status: 'Active', joined: '2023-10-01' },
  { id: 2, name: 'Bob Jones', email: 'bob@example.com', role: 'User', status: 'Active', joined: '2023-10-05' },
  { id: 3, name: 'Charlie Brown', email: 'charlie@example.com', role: 'User', status: 'Inactive', joined: '2023-10-12' },
  { id: 4, name: 'Diana Prince', email: 'diana@example.com', role: 'Pro', status: 'Active', joined: '2023-10-18' },
  { id: 5, name: 'Evan Wright', email: 'evan@example.com', role: 'User', status: 'Flagged', joined: '2023-10-22' },
];

const NOTIFICATIONS = [
  { id: 1, text: 'New voice clone model trained', time: '5m ago' },
  { id: 2, text: 'Server Horizon went offline', time: '1h ago', critical: true },
  { id: 3, text: 'Alice Smith requested Pro upgrade', time: '2h ago' }
];

const NAV_ITEMS = [
  { id: 'safety', icon: Shield, label: 'Safety' },
  { id: 'people', icon: Users, label: 'People' },
  { id: 'revenue', icon: DollarSign, label: 'Revenue' },
  { id: 'system', icon: Activity, label: 'System' },
  { id: 'compliance', icon: FileCheck, label: 'Compliance' }
];

export default function AdminDashboard() {
  const [sidebarOpen, setSidebarOpen] = useState(true);
  const [activeNav, setActiveNav] = useState('system');
  const [showNotifications, setShowNotifications] = useState(false);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    const timer = setTimeout(() => setLoading(false), 1500);
    return () => clearTimeout(timer);
  }, []);

  return (
    <>
      <style>{`
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');
        
        :root {
          --color-bg: #0A0D14;
          --color-surface: #141920;
          --color-surface-hover: #1A1F2E;
          --color-sidebar: #0F1520;
          --color-border: #1E2533;
          --color-accent: #6366F1;
          --color-muted: #6B7280;
        }

        body {
          font-family: 'Inter', sans-serif;
          background-color: var(--color-bg);
          color: #FFFFFF;
          margin: 0;
        }

        .shimmer {
          background: linear-gradient(90deg, #1A1F2E 0%, #232B3A 50%, #1A1F2E 100%);
          background-size: 200% 100%;
          animation: shimmer 2s infinite linear;
        }

        @keyframes shimmer {
          0% { background-position: -200% 0; }
          100% { background-position: 200% 0; }
        }

        @keyframes pulse-amber {
          0% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.7); }
          70% { box-shadow: 0 0 0 6px rgba(245, 158, 11, 0); }
          100% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0); }
        }

        @keyframes pulse-red {
          0% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7); }
          70% { box-shadow: 0 0 0 6px rgba(239, 68, 68, 0); }
          100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); }
        }

        .dot-amber {
          animation: pulse-amber 2s infinite;
        }
        .dot-red {
          animation: pulse-red 2s infinite;
        }

        @media (prefers-reduced-motion: reduce) {
          * {
            animation-duration: 0.01ms !important;
            animation-iteration-count: 1 !important;
            transition-duration: 0.01ms !important;
            scroll-behavior: auto !important;
          }
        }
        
        .recharts-tooltip-cursor {
          fill: rgba(30, 37, 51, 0.5);
        }
      `}</style>

      <div className="min-h-screen w-full bg-[#0A0D14] text-white">
        
        {/* SIDEBAR */}
        <aside 
          className={`fixed left-0 top-0 bottom-0 flex flex-col bg-[#0F1520] border-r border-[#1E2533] transition-all duration-200 ease-in-out z-20 ${sidebarOpen ? 'w-[240px]' : 'w-[64px]'}`}
        >
          <div className="flex items-center justify-between h-[60px] px-4 border-b border-[#1E2533]">
            {sidebarOpen && <span className="font-bold text-lg tracking-tight">Voicra<span className="text-[#6366F1]">.ai</span></span>}
            <button onClick={() => setSidebarOpen(!sidebarOpen)} className="p-1.5 hover:bg-[#1A1F2E] rounded cursor-pointer text-[#6B7280] hover:text-white transition-colors mx-auto">
              <Menu size={20} />
            </button>
          </div>
          <nav className="flex-1 py-4 flex flex-col gap-2 px-3">
            {NAV_ITEMS.map(item => {
              const Icon = item.icon;
              const isActive = activeNav === item.id;
              return (
                <div key={item.id} className="relative group">
                  <button 
                    onClick={() => setActiveNav(item.id)}
                    className={\`w-full flex items-center p-2.5 rounded-lg transition-colors cursor-pointer relative \${isActive ? 'bg-[#6366F1]/10 text-white' : 'text-[#6B7280] hover:bg-[#1A1F2E] hover:text-white'} \${!sidebarOpen ? 'justify-center' : 'justify-start'}\`}
                  >
                    {isActive && <div className="absolute left-0 top-0 bottom-0 w-1 bg-[#6366F1] rounded-r-md"></div>}
                    <Icon size={20} className={\`\${isActive ? 'text-[#6366F1]' : ''} \${sidebarOpen ? 'mr-3' : ''}\`} />
                    {sidebarOpen && <span className="font-medium text-sm">{item.label}</span>}
                  </button>
                  {!sidebarOpen && (
                    <div className="absolute left-full top-1/2 -translate-y-1/2 ml-2 px-2.5 py-1.5 bg-[#1E2533] text-white text-xs font-medium rounded opacity-0 group-hover:opacity-100 transition-opacity pointer-events-none whitespace-nowrap z-50">
                      {item.label}
                    </div>
                  )}
                </div>
              );
            })}
          </nav>
        </aside>

        {/* MAIN CONTENT */}
        <div className={`flex flex-col min-h-screen transition-all duration-200 ease-in-out ${sidebarOpen ? 'ml-[240px]' : 'ml-[64px]'}`}>
          
          {/* HEADER */}
          <header className="sticky top-0 h-[60px] flex items-center justify-between px-8 border-b border-[#1E2533] bg-[#0A0D14]/90 backdrop-blur-md z-10 shrink-0">
            <div className="flex-1 max-w-md relative">
              <Search className="absolute left-4 top-1/2 -translate-y-1/2 text-[#6B7280]" size={18} />
              <input 
                type="text" 
                placeholder="Search..." 
                className="w-full h-[44px] bg-[#1A1F2E] border border-[#1E2533] rounded-full pl-11 pr-16 text-sm text-white placeholder-[#6B7280] focus:outline-none focus:border-[#6366F1] transition-colors"
              />
              <div className="absolute right-3 top-1/2 -translate-y-1/2 flex items-center">
                <span className="text-[11px] font-medium text-[#6B7280] bg-[#0A0D14] px-2 py-1 rounded border border-[#1E2533]">CMD+K</span>
              </div>
            </div>
            <div className="flex items-center gap-5 relative">
              <button 
                onClick={() => setShowNotifications(!showNotifications)}
                className="relative p-2 text-[#6B7280] hover:text-white transition-colors cursor-pointer"
              >
                <Bell size={20} />
                <span className="absolute top-1.5 right-1.5 w-2.5 h-2.5 bg-red-500 rounded-full border-2 border-[#0A0D14]"></span>
              </button>
              
              {showNotifications && (
                <div className="absolute top-full right-12 mt-2 w-80 bg-[rgba(15,21,32,0.95)] backdrop-blur-md border border-[#1E2533] rounded-xl shadow-2xl z-50 overflow-hidden">
                  <div className="p-4 border-b border-[#1E2533] flex justify-between items-center bg-[#0F1520]">
                    <span className="font-semibold text-sm">Notifications</span>
                    <span className="text-xs text-[#6366F1] cursor-pointer hover:underline">Mark all read</span>
                  </div>
                  <div className="max-h-[320px] overflow-y-auto">
                    {NOTIFICATIONS.map(n => (
                      <div key={n.id} className="p-4 border-b border-[#1E2533] hover:bg-[#1A1F2E] transition-colors cursor-pointer flex gap-3">
                        <div className={\`w-2 h-2 mt-1.5 rounded-full shrink-0 \${n.critical ? 'bg-red-500 dot-red' : 'bg-[#6366F1]'}\`}></div>
                        <div>
                          <p className="text-sm text-gray-200 leading-tight">{n.text}</p>
                          <p className="text-xs text-[#6B7280] mt-1.5">{n.time}</p>
                        </div>
                      </div>
                    ))}
                  </div>
                </div>
              )}

              <div className="w-9 h-9 rounded-full bg-gradient-to-tr from-[#6366F1] to-[#06B6D4] p-[2px] cursor-pointer hover:opacity-90 transition-opacity">
                <div className="w-full h-full rounded-full bg-[#1A1F2E] border-[2px] border-[#0A0D14] overflow-hidden flex items-center justify-center">
                  <span className="text-xs font-bold">AD</span>
                </div>
              </div>
            </div>
          </header>

          {/* SCROLLABLE CONTENT */}
          <main className="flex-1 px-8 py-6">
            
            {/* PAGE HEADER */}
            <div className="flex flex-col md:flex-row md:items-end justify-between mb-8 gap-4">
              <div>
                <h1 className="text-[28px] font-bold text-white tracking-tight leading-tight">Dashboard</h1>
                <p className="text-[#6B7280] text-sm mt-1">Last updated: just now</p>
              </div>
              <button className="flex items-center gap-2 bg-[#6366F1] hover:bg-[#4F46E5] text-white px-4 py-2.5 rounded-lg text-sm font-semibold transition-colors shadow-[0_0_15px_rgba(99,102,241,0.2)] cursor-pointer">
                <Download size={16} />
                Export Report
              </button>
            </div>

            {/* KPI GRID */}
            <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-6 mb-8">
              {KPI_DATA.map(kpi => (
                <div 
                  key={kpi.id} 
                  className="bg-[#141920] border border-[#1E2533] rounded-[12px] p-6 transition-all duration-150 ease-out hover:-translate-y-[2px] hover:border-[#6366F1]/40 hover:shadow-[0_8px_30px_rgba(0,0,0,0.4)] group relative overflow-hidden"
                >
                  <div className="flex justify-between items-start mb-2">
                    <h3 className="text-[13px] uppercase tracking-wide text-[#6B7280] font-semibold">{kpi.label}</h3>
                    {kpi.trend && (
                      <span className={\`text-xs font-medium flex items-center gap-0.5 \${kpi.trendUp ? 'text-[#10B981]' : kpi.trendUp === false ? 'text-red-500' : 'text-[#6B7280]'}\`}>
                        {kpi.trendUp && <ArrowUpRight size={14} />}
                        {kpi.trendUp === false && <ArrowDownRight size={14} />}
                        {!kpi.trendUp && kpi.trendUp !== false && <ArrowRight size={14} />}
                        {kpi.trend}
                      </span>
                    )}
                    {kpi.badge && (
                      <span className={\`w-2.5 h-2.5 rounded-full \${
                        kpi.badge === 'orange' ? 'bg-orange-500' : 
                        kpi.badge === 'green' ? 'bg-[#10B981]' : 
                        'bg-[#10B981] dot-amber' 
                      }\`}></span>
                    )}
                  </div>
                  
                  <div className="flex items-end justify-between mt-4">
                    <span className="text-[36px] font-bold text-white tracking-tight leading-none">{kpi.value}</span>
                    
                    {kpi.data && (
                      <div className="w-[80px] h-[32px] opacity-70 group-hover:opacity-100 transition-opacity">
                        {loading ? (
                          <div className="w-full h-full rounded shimmer"></div>
                        ) : (
                          <ResponsiveContainer width="100%" height="100%">
                            {kpi.type === 'line' ? (
                              <LineChart data={kpi.data.map((v,i) => ({val:v}))}>
                                <Line type="monotone" dataKey="val" stroke={kpi.color} strokeWidth={2} dot={false} isAnimationActive={false} />
                              </LineChart>
                            ) : kpi.type === 'bar' ? (
                              <BarChart data={kpi.data.map((v,i) => ({val:v}))}>
                                <Bar dataKey="val" fill={kpi.color} radius={[2,2,0,0]} isAnimationActive={false} />
                              </BarChart>
                            ) : (
                              <AreaChart data={kpi.data.map((v,i) => ({val:v}))}>
                                <Area type="monotone" dataKey="val" stroke={kpi.color} fill={kpi.color} fillOpacity={0.2} strokeWidth={2} isAnimationActive={false} />
                              </AreaChart>
                            )}
                          </ResponsiveContainer>
                        )}
                      </div>
                    )}
                  </div>
                </div>
              ))}
            </div>

            {/* CHARTS ROW */}
            <div className="flex flex-col xl:flex-row gap-6 mb-8">
              {/* AREA CHART */}
              <div className="w-full xl:w-[65%] bg-[#141920] border border-[#1E2533] rounded-[12px] p-6">
                <div className="flex items-center justify-between mb-6">
                  <h2 className="text-lg font-semibold text-white">Conversation Volume</h2>
                  <select className="bg-[#1A1F2E] border border-[#1E2533] text-[#6B7280] text-sm rounded-md px-3 py-1.5 outline-none focus:border-[#6366F1] cursor-pointer">
                    <option>Last 7 Days</option>
                    <option>Last 30 Days</option>
                  </select>
                </div>
                <div className="h-[280px] w-full">
                  {loading ? (
                    <div className="w-full h-full rounded-lg shimmer"></div>
                  ) : (
                    <ResponsiveContainer width="100%" height="100%">
                      <AreaChart data={VOL_DATA} margin={{ top: 10, right: 0, left: -20, bottom: 0 }}>
                        <defs>
                          <linearGradient id="colorVol" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="5%" stopColor="#6366F1" stopOpacity={0.4}/>
                            <stop offset="95%" stopColor="#6366F1" stopOpacity={0}/>
                          </linearGradient>
                        </defs>
                        <CartesianGrid strokeDasharray="3 3" vertical={false} stroke="#1E2533" />
                        <XAxis dataKey="name" stroke="#1E2533" tick={{fill: '#6B7280', fontSize: 12}} tickLine={false} axisLine={false} dy={10} />
                        <RechartsTooltip 
                          contentStyle={{ backgroundColor: 'rgba(15,21,32,0.95)', border: '1px solid #1E2533', borderRadius: '8px', color: '#fff' }}
                          itemStyle={{ color: '#fff' }}
                          cursor={{ stroke: 'rgba(99, 102, 241, 0.2)', strokeWidth: 2 }}
                        />
                        <Area type="monotone" dataKey="value" stroke="#6366F1" strokeWidth={3} fillOpacity={1} fill="url(#colorVol)" />
                      </AreaChart>
                    </ResponsiveContainer>
                  )}
                </div>
              </div>

              {/* DONUT CHART */}
              <div className="w-full xl:w-[35%] bg-[#141920] border border-[#1E2533] rounded-[12px] p-6 flex flex-col">
                <h2 className="text-lg font-semibold text-white mb-2">Revenue Breakdown</h2>
                <div className="flex-1 flex flex-col items-center justify-center relative">
                  {loading ? (
                    <div className="w-[200px] h-[200px] rounded-full shimmer my-4"></div>
                  ) : (
                    <>
                      <div className="h-[220px] w-full relative">
                        <ResponsiveContainer width="100%" height="100%">
                          <PieChart>
                            <Pie
                              data={REV_DATA}
                              cx="50%"
                              cy="50%"
                              innerRadius={65}
                              outerRadius={85}
                              paddingAngle={5}
                              dataKey="value"
                              stroke="none"
                            >
                              {REV_DATA.map((entry, index) => (
                                <Cell key={\`cell-\${index}\`} fill={entry.color} />
                              ))}
                            </Pie>
                            <RechartsTooltip 
                              contentStyle={{ backgroundColor: 'rgba(15,21,32,0.95)', border: '1px solid #1E2533', borderRadius: '8px' }}
                              itemStyle={{ color: '#fff' }}
                            />
                          </PieChart>
                        </ResponsiveContainer>
                        <div className="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
                          <span className="text-[#6B7280] text-xs font-medium uppercase tracking-wider">MRR</span>
                          <span className="text-xl font-bold text-white mt-0.5">$0.00</span>
                        </div>
                      </div>
                      <div className="w-full mt-4 flex flex-col gap-3 px-2">
                        {REV_DATA.map(item => (
                          <div key={item.name} className="flex items-center justify-between text-sm">
                            <div className="flex items-center gap-3">
                              <span className="w-3 h-3 rounded-full" style={{ backgroundColor: item.color }}></span>
                              <span className="text-[#6B7280] font-medium">{item.name}</span>
                            </div>
                            <span className="font-semibold text-white">\${item.value}</span>
                          </div>
                        ))}
                      </div>
                    </>
                  )}
                </div>
              </div>
            </div>

            {/* SYSTEM HEALTH */}
            <div className="mb-8">
              <h2 className="text-lg font-semibold text-white mb-4">System Health</h2>
              <div className="flex flex-col md:flex-row gap-4">
                {HEALTH_DATA.map(item => (
                  <div key={item.id} className="flex-1 bg-[#141920] border border-[#1E2533] rounded-lg p-4 flex items-center gap-4 hover:bg-[#1A1F2E] transition-colors cursor-pointer">
                    <div className={\`w-2.5 h-2.5 rounded-full shrink-0 \${
                      item.state === 'green' ? 'bg-[#10B981]' : 
                      item.state === 'amber' ? 'bg-amber-500 dot-amber' : 
                      'bg-red-500 dot-red'
                    }\`}></div>
                    <div>
                      <p className="text-[13px] text-[#6B7280] mb-0.5">{item.label}</p>
                      <p className="text-[15px] font-bold text-white">{item.status}</p>
                    </div>
                  </div>
                ))}
              </div>
            </div>

            {/* BOTTOM ROW */}
            <div className="flex flex-col xl:flex-row gap-6">
              
              {/* RECENT USERS */}
              <div className="w-full xl:w-[65%] bg-[#141920] border border-[#1E2533] rounded-[12px] overflow-hidden">
                <div className="p-6 border-b border-[#1E2533] flex justify-between items-center bg-[#0F1520]">
                  <h2 className="text-lg font-semibold text-white">Recent Users</h2>
                  <button className="text-[#6366F1] text-sm font-semibold hover:text-[#4F46E5] transition-colors cursor-pointer">View All</button>
                </div>
                <div className="overflow-x-auto">
                  <table className="w-full text-left text-sm text-gray-300">
                    <thead className="text-[12px] uppercase tracking-wide text-[#6B7280] bg-[#0F1520] border-b border-[#1E2533]">
                      <tr>
                        <th className="px-6 py-4 font-semibold">User</th>
                        <th className="px-6 py-4 font-semibold">Role</th>
                        <th className="px-6 py-4 font-semibold">Status</th>
                        <th className="px-6 py-4 font-semibold">Joined</th>
                        <th className="px-6 py-4 font-semibold text-right">Actions</th>
                      </tr>
                    </thead>
                    <tbody className="divide-y divide-[#1E2533]">
                      {USERS_DATA.map(user => (
                        <tr key={user.id} className="hover:bg-[#1A1F2E] transition-colors group cursor-pointer">
                          <td className="px-6 py-4 flex items-center gap-4">
                            <div className="w-9 h-9 rounded-full bg-[#1E2533] text-[#6366F1] flex items-center justify-center font-bold text-sm">
                              {user.name.charAt(0)}
                            </div>
                            <div>
                              <div className="font-semibold text-white">{user.name}</div>
                              <div className="text-[#6B7280] text-xs mt-0.5">{user.email}</div>
                            </div>
                          </td>
                          <td className="px-6 py-4">
                            <span className="px-2.5 py-1 rounded bg-[#1A1F2E] border border-[#1E2533] text-[11px] font-medium text-[#E5E7EB]">
                              {user.role}
                            </span>
                          </td>
                          <td className="px-6 py-4">
                            <span className={\`px-2.5 py-1 rounded-full text-[11px] font-semibold tracking-wide flex items-center gap-1.5 w-max \${
                              user.status === 'Active' ? 'bg-[#10B981]/10 text-[#10B981] border border-[#10B981]/20' : 
                              user.status === 'Flagged' ? 'bg-orange-500/10 text-orange-500 border border-orange-500/20' : 
                              'bg-[#6B7280]/10 text-[#9CA3AF] border border-[#6B7280]/20'
                            }\`}>
                              <span className={\`w-1.5 h-1.5 rounded-full \${user.status === 'Active' ? 'bg-[#10B981]' : user.status === 'Flagged' ? 'bg-orange-500' : 'bg-[#6B7280]'}\`}></span>
                              {user.status}
                            </span>
                          </td>
                          <td className="px-6 py-4 text-[#6B7280] text-[13px]">{user.joined}</td>
                          <td className="px-6 py-4 text-right">
                            <button className="text-[#6B7280] hover:text-white transition-colors opacity-0 group-hover:opacity-100 p-1 cursor-pointer">
                              <MoreVertical size={18} />
                            </button>
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              </div>

              {/* QUICK ACTIONS */}
              <div className="w-full xl:w-[35%] bg-[#141920] border border-[#1E2533] rounded-[12px] p-6">
                <h2 className="text-lg font-semibold text-white mb-5">Quick Actions</h2>
                <div className="flex flex-col gap-3">
                  {[
                    { id: 1, label: 'Invite User', desc: 'Send an email invitation', icon: UserPlus },
                    { id: 2, label: 'Review Flagged', desc: '3 items require attention', icon: Flag },
                    { id: 3, label: 'Export Data', desc: 'Download CSV dumps', icon: Download },
                    { id: 4, label: 'Configure API', desc: 'Manage webhook endpoints', icon: Settings },
                  ].map(action => (
                    <div key={action.id} className="flex items-center justify-between p-3.5 rounded-lg border border-[#1E2533] bg-[#0A0D14] hover:border-[#6366F1]/50 hover:bg-[#1A1F2E] cursor-pointer transition-all group">
                      <div className="flex items-center gap-4">
                        <div className="w-10 h-10 rounded-full bg-[#6366F1]/10 flex items-center justify-center text-[#6366F1] group-hover:bg-[#6366F1] group-hover:text-white transition-colors">
                          <action.icon size={18} />
                        </div>
                        <div>
                          <p className="font-semibold text-sm text-white">{action.label}</p>
                          <p className="text-xs text-[#6B7280] mt-0.5">{action.desc}</p>
                        </div>
                      </div>
                      <ChevronRight size={18} className="text-[#6B7280] group-hover:text-white group-hover:translate-x-1 transition-transform" />
                    </div>
                  ))}
                </div>
              </div>

            </div>
          </main>
        </div>
      </div>
    </>
  );
}
