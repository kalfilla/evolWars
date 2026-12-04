//KaL_Fa
var total_time = 0;
var validation_count = 0;
var validation = false;
function validation_effect(){
	if(validation){
		if(total_time<30){
			if(validation_count<3){
				$('#validation_load').html($('#validation_load').html()+'.');
				setTimeout("validation_effect()",1000);
				validation_count++;
			} else {
				validation_count = 0;
				$('#validation_load').html('');
				setTimeout("validation_effect()",1000);
			}
		} else {
			$('#validation_message').html("Parece que hemos encontrado un problema con el servidor, el servidor no responde.<br />Vuelva a intentar y si el problema persiste pongase en contacto con el administrador del sitio<br /><a class=\"link_verde\" id=\"mailto\" href=\"mailto:kalfilla@gmail.com\" title=\"listado de cambios\">Administrador</a><br />Esta ventana se cerrará sola.");
			$('#validation_load').html($('#validation_load').html()+'.');
			setTimeout("$.prompt.close()",5000);
			total_time = validation_count = 0;
			validation = false;
		}
		total_time++;
	}
}