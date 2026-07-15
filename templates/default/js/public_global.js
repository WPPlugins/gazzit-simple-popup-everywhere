/**
 * Created by User2 on 20.02.2017.
 */
var gazzitPopupGlobalObj = [];
(function($) {
    var gazzitPopupGlobal = function (id, options) {
        var self = this;
        self.ID = id;
        self.POPUP = false;
        self.SPLASH = false;
        self.APPEAR_TIMER = false;
        self.default = {

        };
        self.options = {};
        self.setOptions = function(options){
            self.options = self.default;
            options = options ? options : [];
            $.each(options, function(index, data){
                self.options[index] = data;
            });
        };
        self.setOptions(options);
        self.getOption = function(name) {
            if(typeof(self.options[name]) === 'undefined'){
                return false;
            }else{
                return self.options[name]
            }
        };
        self.setLoader = function(element){
            element.prepend('<div class="splash"><div class="loader">Loading...</div></div>')
        };

        self.getPopup = function(){
            if(!self.POPUP) {
                self.POPUP = $('.gazzit_simplepopup_' + self.ID + '');
            }
            return self.POPUP;
        };
        self.getSplash = function(){
            if(!self.SPLASH) {
                self.SPLASH = self.getPopup().find('.splash');
            }
            return self.SPLASH;
        };

        self.bindPopupOne = function () {
            self.bindAppers();
            self.bindSpalsh();
            self.bindClose();
        };
        self.bindSpalsh = function(){
            var splashClose = self.getOption('splashClose');
            if(splashClose){
                self.getSplash().on('click', function(){
                    self.getPopup().hide();
                })
            }
        };
        self.bindAppers = function(){
            var appearDelay = self.getOption('appearDelay');
            if(appearDelay > 0){
                self.APPEAR_TIMER = setTimeout(function(){
                    self.getPopup().show();
                }, appearDelay*1000);
            }else{
                self.getPopup().show();
            }
        };
        self.bindClose = function(){
            self.getPopup().find('.close').on('click', function(event){
                event.preventDefault();
                event.stopPropagation();
                self.getPopup().hide();
            })
        };

        self.init = function () {
            self.getPopup().addClass('binded');
            self.bindPopupOne();
        };
        self.init();
    };



    $(document).ready(function () {

        if(typeof(simplePopupSettingsGlobal) !== 'undefined') {
            $.each(simplePopupSettingsGlobal, function (popup_id, options) {
                gazzitPopupGlobalObj[popup_id] = new gazzitPopupGlobal(popup_id, options);
            })
        }

        $('.gazzit_simplepopup:not(.binded)').each(function(){
            var options = {};
            var popup_id = $(this).attr('rel');
            gazzitPopupGlobalObj[popup_id] = new gazzitPopupGlobal(popup_id, options);
        });





    });
})( jQuery );