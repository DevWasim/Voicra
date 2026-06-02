import { useState } from 'react';

const PricingSection = () => {
  const [isAnnual, setIsAnnual] = useState(false);

  return (
    <section className="w-full py-20 bg-[#080E1D]">
      <div className="max-w-7xl mx-auto px-4 md:px-8">
        
        <div className="flex justify-center items-center gap-2 mb-8">
          <span className="text-[14px] text-white/60">
            6,200+ families have preserved a loved one's voice
          </span>
          <div className="flex items-center gap-1">
            {[1, 2, 3, 4, 5].map((i) => (
              <svg key={i} viewBox="0 0 16 16" fill="#C49A5A" className="w-4 h-4">
                <path d="M8 1l2.2 4.5 5 .7-3.6 3.5.9 5L8 12.3 3.5 14.7l.9-5L.8 6.2l5-.7L8 1z" />
              </svg>
            ))}
          </div>
        </div>

        <div className="flex justify-center mb-[32px]">
          <div className="flex items-center bg-[#0D1426] border border-[#1E2D4A] rounded-full p-1">
            <button
              onClick={() => setIsAnnual(false)}
              className={`h-[48px] px-6 rounded-full text-[15px] font-medium transition-colors ${
                !isAnnual ? 'bg-[#C49A5A] text-[#1A0E00]' : 'bg-transparent text-white/60'
              }`}
            >
              Monthly
            </button>
            <button
              onClick={() => setIsAnnual(true)}
              className={`h-[48px] px-6 rounded-full text-[15px] font-medium transition-colors ${
                isAnnual ? 'bg-[#C49A5A] text-[#1A0E00]' : 'bg-transparent text-white/60'
              }`}
            >
              Annual — 2 months free
            </button>
          </div>
        </div>

        <div className="grid grid-cols-1 lg:grid-cols-3 gap-8">
          
          <div className="bg-[#0D1426] border border-[#1E2D4A] rounded-[16px] p-6 flex flex-col h-full">
            <div className="flex-grow">
              <h3 className="text-[24px] font-bold font-serif text-white">Free</h3>
              <p className="text-[14px] text-white/55 mt-2">
                Enough to begin — hear their words, not yet their voice
              </p>
              
              <div className="mt-6 mb-8">
                <span className="text-[32px] font-bold text-white leading-none">
                  $0/month
                </span>
              </div>

              <ul className="flex flex-col gap-3">
                {[
                  "Preserve 1 loved one's voice",
                  "30 intimate conversations per month",
                  "Text conversations only",
                  "50 MB memory vault"
                ].map((feat, i) => (
                  <li key={i} className="flex items-start text-[15px] text-white">
                    <svg viewBox="0 0 12 12" stroke="#C49A5A" strokeWidth="1.5" fill="none" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true" className="w-[12px] h-[12px] shrink-0 mt-[4px] mr-3">
                      <path d="M2 6.5L4.5 9L10 3" />
                    </svg>
                    <span className="leading-tight">{feat}</span>
                  </li>
                ))}
              </ul>
              
              <div className="italic text-[13px] text-[#C49A5A]/70 mt-3">
                Upgrade to hear their real voice — text fades, voice endures
              </div>
            </div>

            <div className="mt-8">
              <button className="w-full h-[48px] rounded-full bg-white text-[#0D1426] font-medium flex items-center justify-center">
                Begin preserving their memory
              </button>
              <div className="text-[13px] text-white/50 text-center mt-3">
                No card needed · Always free
              </div>
            </div>
          </div>

          <div 
            className="relative bg-[#0D1426] border-[2px] border-[#C49A5A] rounded-[16px] px-6 pb-6 pt-[24px] flex flex-col h-full"
            style={{ transform: 'translateY(-12px)' }}
          >
            <div className="absolute -top-[12px] left-1/2 -translate-x-1/2 bg-[#C49A5A] text-[#1A0E00] text-[11px] font-bold uppercase tracking-widest px-3 py-1 rounded-full whitespace-nowrap">
              MOST CHOSEN
            </div>
            
            <div className="flex-grow">
              <h3 className="text-[24px] font-bold font-serif text-white">Premium</h3>
              <p className="text-[14px] text-white/55 mt-2">
                Voice replies, more personas, and room to grow
              </p>
              
              <div className="mt-6 mb-8">
                <div className="flex items-end gap-3">
                  <span className="text-[32px] font-bold text-white leading-none">
                    {isAnnual ? '$15/mo' : '$19/month'}
                  </span>
                  <span className={`inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-900 text-emerald-300 transition-opacity duration-150 ${isAnnual ? 'opacity-100' : 'opacity-0'}`}>
                    Save $48/yr
                  </span>
                </div>
                <div className="flex flex-col mt-2">
                  {isAnnual ? (
                    <span className="text-[13px] text-white/55">billed $180/yr</span>
                  ) : null}
                  <span className="text-[13px] text-white/50">just $0.63/day</span>
                </div>
              </div>

              <ul className="flex flex-col gap-3 mb-6">
                {[
                  "Preserve up to 5 loved ones",
                  "Unlimited conversations, anytime",
                  "Hear their real voice reply",
                  "5 GB memory vault",
                  "Priority human support"
                ].map((feat, i) => (
                  <li key={i} className="flex items-start text-[15px] text-white">
                    <svg viewBox="0 0 12 12" stroke="#C49A5A" strokeWidth="1.5" fill="none" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true" className="w-[12px] h-[12px] shrink-0 mt-[4px] mr-3">
                      <path d="M2 6.5L4.5 9L10 3" />
                    </svg>
                    <span className="leading-tight">{feat}</span>
                  </li>
                ))}
              </ul>

              <div className="border-t border-[#1E2D4A] pt-[16px]">
                <blockquote className="italic font-serif text-[14px] text-white/85 mb-1">
                  "I thought I'd lost her voice forever. Premium gave it back."
                </blockquote>
                <div className="text-[12px] text-white/50 not-italic">
                  — Sarah M., Premium member
                </div>
              </div>
            </div>

            <div className="mt-8">
              <button className="w-full h-[48px] rounded-full bg-[#C49A5A] text-[#1A0E00] text-[15px] font-semibold flex items-center justify-center">
                Hear their voice again →
              </button>
              <div className="text-[13px] text-white/50 text-center mt-3">
                14-day refund · No questions asked
              </div>
            </div>
          </div>

          <div className="bg-[#0D1426] border border-[#1E2D4A] rounded-[16px] p-6 flex flex-col h-full">
            <div className="flex-grow">
              <h3 className="text-[24px] font-bold font-serif text-white">Legacy</h3>
              <p className="text-[14px] text-white/55 mt-2">
                Unlimited capacity — a family heirloom for generations
              </p>
              
              <div className="mt-6 mb-8">
                <div className="flex items-end gap-3">
                  <span className="text-[32px] font-bold text-white leading-none">
                    {isAnnual ? '$39/mo' : '$49/month'}
                  </span>
                  <span className={`inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-900 text-emerald-300 transition-opacity duration-150 ${isAnnual ? 'opacity-100' : 'opacity-0'}`}>
                    Save $120/yr
                  </span>
                </div>
                <div className="flex flex-col mt-2">
                  {isAnnual ? (
                    <span className="text-[13px] text-white/55">billed $468/yr</span>
                  ) : null}
                </div>
              </div>

              <ul className="flex flex-col gap-3">
                {[
                  "Unlimited loved ones preserved",
                  "Unlimited conversations",
                  "HD voice synthesis — restored perfectly",
                  "50 GB family memory vault",
                  "Full family account sharing",
                  "Complete offline backup — forever"
                ].map((feat, i) => (
                  <li key={i} className="flex items-start text-[15px] text-white">
                    <svg viewBox="0 0 12 12" stroke="#C49A5A" strokeWidth="1.5" fill="none" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true" className="w-[12px] h-[12px] shrink-0 mt-[4px] mr-3">
                      <path d="M2 6.5L4.5 9L10 3" />
                    </svg>
                    <span className="leading-tight">{feat}</span>
                  </li>
                ))}
              </ul>
            </div>

            <div className="mt-8">
              <button className="w-full h-[48px] rounded-full bg-white text-[#0D1426] border border-[#1E2D4A] font-medium flex items-center justify-center">
                Build your family's legacy →
              </button>
              <div className="text-[13px] text-white/50 text-center mt-3">
                Best for whole families
              </div>
            </div>
          </div>

        </div>

        <div className="mt-[32px] flex flex-wrap justify-center items-center gap-[32px]">
          <div className="flex items-center gap-2 text-[13px] text-white/50">
            <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" strokeWidth="1.5" strokeLinecap="round" strokeLinejoin="round" className="w-4 h-4">
              <path d="M4 6V4.5a4 4 0 1 1 8 0V6m-9 0h10a1 1 0 0 1 1 1v6a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1z" />
            </svg>
            <span>End-to-end encrypted</span>
          </div>
          <div className="flex items-center gap-2 text-[13px] text-white/50">
            <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" strokeWidth="1.5" strokeLinecap="round" strokeLinejoin="round" className="w-4 h-4">
              <path d="M8 1.5l5 2v4.5c0 3.5-2.5 6.5-5 8-2.5-1.5-5-4.5-5-8v-4.5l5-2z" />
            </svg>
            <span>GDPR compliant</span>
          </div>
          <div className="flex items-center gap-2 text-[13px] text-white/50">
            <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" strokeWidth="1.5" strokeLinecap="round" strokeLinejoin="round" className="w-4 h-4">
              <path d="M13.5 3.5a3.5 3.5 0 0 0-5 0L8 4l-.5-.5a3.5 3.5 0 0 0-5 5l5 5 5-5a3.5 3.5 0 0 0 0-5z" />
            </svg>
            <span>30-day money-back</span>
          </div>
        </div>

      </div>
    </section>
  );
};

export default PricingSection;
